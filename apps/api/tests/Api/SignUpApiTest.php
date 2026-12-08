<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Demo\DemoData;
use App\Shared\Typed;
use App\SignIn\SignUps;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Uid\Uuid;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * A person signs their organization up alone, then confirms their email with the code Cognito sends. The user pool
 * of MiniStack keeps them for real (ADR 0052).
 */
#[Group('api')]
class SignUpApiTest extends ApiTestCase
{
    use ReadsResources;

    /** MiniStack's user pool checks no code */
    private const string THE_CODE_EMAILED = '123456';
    private const string A_VALID_PASSWORD = 'a long password';

    public function testThePoolLetsAPersonSignUpAndVerifiesTheirEmailWithACode(): void
    {
        $pool = Typed::document($this->cognito()->describeUserPool(['UserPoolId' => self::service(UserPool::class)->id()])['UserPool']);

        $this->assertFalse(self::valueAt($pool, 'AdminCreateUserConfig', 'AllowAdminCreateUserOnly'));
        $this->assertSame(['email'], $pool['AutoVerifiedAttributes']);
    }

    public function testOnlyTheApiSignsUpThroughItsOwnClientWhoseSecretItAloneKnows(): void
    {
        $pool = self::service(UserPool::class);

        $client = Typed::document($this->cognito()->describeUserPoolClient(['UserPoolId' => $pool->id(), 'ClientId' => $pool->signUpClientId()])['UserPoolClient']);

        $this->assertSame(UserPool::SIGN_UP_CLIENT_NAME, $client['ClientName']);
        $this->assertSame($pool->signUpClientSecret(), $client['ClientSecret']);
        $this->assertSame([], $client['ExplicitAuthFlows'] ?? []);
    }

    public function testAPersonSignsUpAndCognitoEmailsThemACodeWhileTheirSignUpAwaitsItsConfirmation(): void
    {
        $id = $this->signUp('julie@exemple.fr');

        $this->assertResponseStatusCodeSame(202);
        $this->assertSame(['UNCONFIRMED', true, 'julie@exemple.fr'], $this->userNamed($id));
        $this->assertSame('awaitingConfirmation', $this->statusOfTheSignUp($id));
    }

    public function testAMembersEmailIsAnsweredAsAFirstSignUpAndNothingIsCreated(): void
    {
        $id = $this->signUp('assistant@solean-it.io');

        $this->assertResponseStatusCodeSame(202);
        $this->assertTrue(Uuid::isValid($id));
        $this->assertSame([DemoData::ASSISTANT], $this->usersWith('assistant@solean-it.io'));
        $this->assertNull(self::tableOf('accounts')->item('SIGN_UP#'.$id, 'SIGN_UP'));
    }

    public function testAPersonWhoLostTheirCodeSignsUpAgain(): void
    {
        $first = $this->signUp('julie@exemple.fr');

        $again = $this->signUp('julie@exemple.fr');

        $this->assertResponseStatusCodeSame(202);
        $this->assertEqualsCanonicalizing([$first, $again], $this->usersWith('julie@exemple.fr'));
        $this->assertSame('awaitingConfirmation', $this->statusOfTheSignUp($again));
    }

    public function testAnOrganizationWithoutItsCorporateNameIsRefusedBeforeCognitoEmailsAnything(): void
    {
        $problem = $this->requestJson('POST', '/api/sign-ups', ['corporateName' => '', 'email' => 'julie@exemple.fr', 'password' => self::A_VALID_PASSWORD]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['signUpWithoutCorporateName', 'corporateName'], [$problem['reason'] ?? null, self::valueAt($problem, 'violations', 0, 'propertyPath')]);
        $this->assertSame([], $this->usersWith('julie@exemple.fr'));
    }

    public function testAPasswordShorterThanThePoolAllowsIsRefusedOnItsField(): void
    {
        $problem = $this->requestJson('POST', '/api/sign-ups', ['corporateName' => 'Atelier Martin', 'email' => 'julie@exemple.fr', 'password' => 'short']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('password', self::valueAt($problem, 'violations', 0, 'propertyPath'));
        $this->assertSame([], $this->usersWith('julie@exemple.fr'));
    }

    public function testAnInvalidEmailIsRefusedOnItsField(): void
    {
        $problem = $this->requestJson('POST', '/api/sign-ups', ['corporateName' => 'Atelier Martin', 'email' => 'not an email', 'password' => self::A_VALID_PASSWORD]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('email', self::valueAt($problem, 'violations', 0, 'propertyPath'));
    }

    public function testAPersonConfirmsTheirEmailAndTheirSignUpAwaitsItsValidation(): void
    {
        $id = $this->signUp('julie@exemple.fr');

        $this->confirm($id);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame(['CONFIRMED', false, 'julie@exemple.fr'], $this->userNamed($id));
        $this->assertSame('awaitingValidation', $this->statusOfTheSignUp($id));
    }

    public function testAPersonWhoseSignUpAwaitsItsValidationCannotSignIn(): void
    {
        $this->confirm($this->signUp('julie@exemple.fr'));

        try {
            $pool = self::service(UserPool::class);
            $this->cognito()->adminInitiateAuth([
                'UserPoolId' => $pool->id(),
                'ClientId' => $pool->clientId(),
                'AuthFlow' => 'ADMIN_USER_PASSWORD_AUTH',
                'AuthParameters' => ['USERNAME' => 'julie@exemple.fr', 'PASSWORD' => self::A_VALID_PASSWORD],
            ]);
            $this->fail('A person whose sign-up awaits its validation signed in');
        } catch (CognitoIdentityProviderException $refusal) {
            $this->assertSame(['NotAuthorizedException', 'User is disabled.'], [$refusal->getAwsErrorCode(), $refusal->getAwsErrorMessage()]);
        }
    }

    public function testTheIdAnsweredToAKnownEmailIsConfirmedAsAWrongCode(): void
    {
        $id = $this->signUp('assistant@solean-it.io');

        $this->confirm($id);

        $this->assertResponseStatusCodeSame(422);
        $problem = $this->responseData();
        $this->assertSame(['codeMismatch', 'code'], [$problem['reason'] ?? null, self::valueAt($problem, 'violations', 0, 'propertyPath')]);
    }

    public function testOfTwoSignUpsOfOneEmailTheSecondConfirmedIsAnsweredTheSameAndAwaitsNoValidation(): void
    {
        $first = $this->signUp('julie@exemple.fr');
        $second = $this->signUp('julie@exemple.fr');
        $this->confirm($first);

        $this->confirm($second);

        $this->assertResponseStatusCodeSame(204);
        $this->assertFalse($this->userNamed($second)[1], 'MiniStack confirms a second holder of the email, which then cannot sign in');
        $this->assertSame('awaitingConfirmation', $this->statusOfTheSignUp($second));
    }

    public function testAConfirmationWithoutItsCodeIsRefusedOnItsField(): void
    {
        $id = $this->signUp('julie@exemple.fr');

        $problem = $this->requestJson('POST', sprintf('/api/sign-ups/%s/confirmation', $id), ['code' => '']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('code', self::valueAt($problem, 'violations', 0, 'propertyPath'));
        $this->assertSame('awaitingConfirmation', $this->statusOfTheSignUp($id));
    }

    public function testASignUpMadeOnCognitoWithoutTheApiIsConfirmedThereButAwaitsNoValidation(): void
    {
        $id = self::newIdentity();
        self::service(SignUps::class)->signUp($id, 'julie@exemple.fr', self::A_VALID_PASSWORD);

        $this->confirm($id);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame(['CONFIRMED', false, 'julie@exemple.fr'], $this->userNamed($id));
        $this->assertNull(self::tableOf('accounts')->item('SIGN_UP#'.$id, 'SIGN_UP'));
    }

    public function testAConfirmedSignUpsEmailIsAnsweredAsAFirstSignUpAndNothingIsCreated(): void
    {
        $first = $this->signUp('julie@exemple.fr');
        $this->confirm($first);

        $again = $this->signUp('julie@exemple.fr');

        $this->assertResponseStatusCodeSame(202);
        $this->assertSame([$first], $this->usersWith('julie@exemple.fr'));
        $this->assertNull(self::tableOf('accounts')->item('SIGN_UP#'.$again, 'SIGN_UP'));
    }

    private function confirm(string $id, string $code = self::THE_CODE_EMAILED): void
    {
        $this->requestJson('POST', sprintf('/api/sign-ups/%s/confirmation', $id), ['code' => $code]);
    }

    private function signUp(string $email, string $corporateName = 'Atelier Martin', string $password = self::A_VALID_PASSWORD): string
    {
        return Typed::string($this->requestJson('POST', '/api/sign-ups', ['corporateName' => $corporateName, 'form' => 'SARL', 'email' => $email, 'password' => $password])['id'] ?? null);
    }

    /**
     * @return array{string, bool, string} its status, whether it is enabled, its email
     */
    private function userNamed(string $username): array
    {
        $user = $this->cognito()->adminGetUser(['UserPoolId' => self::service(UserPool::class)->id(), 'Username' => $username]);
        $attributes = array_column(Typed::documents($user['UserAttributes'] ?? []), 'Value', 'Name');

        return [Typed::string($user['UserStatus']), Typed::bool($user['Enabled']), Typed::string($attributes['email'])];
    }

    /**
     * @return list<string> the names of the users with this email
     */
    private function usersWith(string $email): array
    {
        $users = $this->cognito()->listUsers(['UserPoolId' => self::service(UserPool::class)->id(), 'Filter' => sprintf('email = "%s"', $email)])['Users'] ?? [];

        return Typed::strings(array_column(Typed::documents($users), 'Username'));
    }

    private function statusOfTheSignUp(string $id): string
    {
        return Typed::string(self::valueAt(self::storedItem(self::tableOf('accounts'), 'SIGN_UP#'.$id, 'SIGN_UP'), 'signUp', 'status'));
    }

    private function cognito(): CognitoIdentityProviderClient
    {
        return self::service(CognitoIdentityProviderClient::class);
    }
}
