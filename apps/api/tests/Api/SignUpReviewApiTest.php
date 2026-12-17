<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Demo\DemoData;
use App\Shared\Typed;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * The super administrator reviews the sign-ups whose email is confirmed (ADR 0262). The email shown is the one
 * Cognito keeps.
 */
#[Group('api')]
class SignUpReviewApiTest extends ApiTestCase
{
    use ReadsResources;

    /** MiniStack's user pool checks no code */
    private const string THE_CODE_EMAILED = '123456';
    private const string A_VALID_PASSWORD = 'a long password';

    public function testTheSuperAdministratorListsTheSignUpsToValidateTheOldestFirst(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->signUp('paul@exemple.fr', 'Garage Dupont');
        $durand = $this->aConfirmedSignUp('marc@exemple.fr', 'Boulangerie Durand');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $list = $this->requestJson('GET', '/api/sign-ups');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            [$martin, 'Atelier Martin', 'SARL', 'julie@exemple.fr', 'awaitingValidation', 1, '/api/sign-ups/'.$martin],
            [$durand, 'Boulangerie Durand', 'SARL', 'marc@exemple.fr', 'awaitingValidation', 1, '/api/sign-ups/'.$durand],
        ], array_map(self::summaryOf(...), self::recordsAt($list, 'items')));
        $this->assertSame(['self' => ['href' => '/api/sign-ups?list=toValidate', 'method' => 'GET']], $list['_links']);
    }

    public function testTheSuperAdministratorCountsTheSignUpsAwaitingValidation(): void
    {
        $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->aConfirmedSignUp('marc@exemple.fr', 'Boulangerie Durand');
        $this->signUp('paul@exemple.fr', 'Garage Dupont');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $count = $this->requestJson('GET', '/api/sign-ups/awaiting-validation');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['count' => 2, '_links' => ['self' => ['href' => '/api/sign-ups/awaiting-validation', 'method' => 'GET']]], $count);
    }

    public function testMyAccountLeadsASuperAdministratorToTheSignUps(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $links = Typed::document($this->requestJson('GET', '/api/me')['_links']);

        $this->assertSame(['href' => '/api/sign-ups', 'method' => 'GET'], $links['signUps'] ?? null);
    }

    public function testMyAccountLeadsNoAdministratorOfAnAccountToTheSignUps(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $links = Typed::document($this->requestJson('GET', '/api/me')['_links']);

        $this->assertArrayNotHasKey('signUps', $links);
    }

    public function testTheDemonstrationHasASuperAdministratorOfItsOwn(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$this->tokensOf(DemoData::SUPER_ADMINISTRATOR)['AccessToken']);

        $list = $this->requestJson('GET', '/api/sign-ups');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['href' => '/api/sign-ups?list=toValidate', 'method' => 'GET'], self::valueAt($list, '_links', 'self'));
    }

    public function testNoSignUpIsEverDeleted(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $this->requestJson('DELETE', '/api/sign-ups/'.$martin);

        $this->assertResponseStatusCodeSame(405);
    }

    public function testTheSuperAdministratorViewsASignUp(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $signUp = $this->requestJson('GET', '/api/sign-ups/'.$martin);

        $this->assertResponseIsSuccessful();
        $this->assertSame([$martin, 'Atelier Martin', 'SARL', 'julie@exemple.fr', 'awaitingValidation', 1, '/api/sign-ups/'.$martin], self::summaryOf($signUp));
        $this->assertSame(['2026-10-15T09:00:00+00:00', '2026-10-15T09:00:00+00:00'], [$signUp['signedUpAt'], $signUp['modifiedAt']]);
    }

    public function testASignUpToValidateOffersEachDecision(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $signUp = $this->requestJson('GET', '/api/sign-ups/'.$martin);

        $this->assertSame([
            'accept' => ['href' => '/api/sign-ups/'.$martin.'/acceptance', 'method' => 'POST'],
            'attach' => ['href' => '/api/sign-ups/'.$martin.'/attachment', 'method' => 'POST'],
            'refuse' => ['href' => '/api/sign-ups/'.$martin.'/refusal', 'method' => 'POST'],
            'freeze' => ['href' => '/api/sign-ups/'.$martin.'/freeze', 'method' => 'POST'],
        ], array_diff_key(Typed::document($signUp['_links']), ['self' => true]));
    }

    public function testThePersonWhoseSignUpIsRefusedSignsInToReadTheRefusal(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->requestJson('POST', '/api/sign-ups/'.$martin.'/refusal');

        $this->signInAsThePersonOf($martin);
        $problem = $this->requestJson('GET', '/api/me');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(['Forbidden', 'The sign-up is refused.', 'signUpRefused'], [$problem['title'], $problem['detail'], $problem['reason']]);
    }

    public function testThePersonWhoseSignUpIsRefusedSignsUpAgainWithTheSameEmail(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->requestJson('POST', '/api/sign-ups/'.$martin.'/refusal');

        $this->client->setServerParameter('HTTP_AUTHORIZATION', '');
        $again = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin & fils');

        $this->assertSame($martin, $again, 'the same sign-up, signed up again');
        $this->login('super-administrator');
        $this->assertSame([[$martin, 'Atelier Martin & fils', 'SARL', 'julie@exemple.fr', 'awaitingValidation', 2, '/api/sign-ups/'.$martin]], array_map(self::summaryOf(...), self::recordsAt($this->requestJson('GET', '/api/sign-ups'), 'items')));
        $this->assertSame([], self::recordsAt($this->requestJson('GET', '/api/sign-ups?list=refused'), 'items'));
    }

    public function testTheSuperAdministratorFreezesASignUpWhichStaysToValidateWithoutItsFreeze(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $frozen = $this->requestJson('POST', '/api/sign-ups/'.$martin.'/freeze');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['frozen', ['self', 'accept', 'attach', 'refuse']], [$frozen['status'], array_keys(Typed::document($frozen['_links']))]);
        $this->assertSame([$martin], array_column(self::recordsAt($this->requestJson('GET', '/api/sign-ups'), 'items'), 'id'));
    }

    public function testTheSuperAdministratorRefusesASignUpWhichLeavesTheListToValidateForTheRefusedOnes(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $refused = $this->requestJson('POST', '/api/sign-ups/'.$martin.'/refusal');

        $this->assertResponseIsSuccessful();
        $this->assertSame('refused', $refused['status']);
        $this->assertSame([], self::recordsAt($this->requestJson('GET', '/api/sign-ups'), 'items'));
        $this->assertSame([$martin], array_column(self::recordsAt($this->requestJson('GET', '/api/sign-ups?list=refused'), 'items'), 'id'));
    }

    public function testTheSuperAdministratorAcceptsASignUpWhichOpensItsAccountWithItsPersonAsAdministrator(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $accepted = $this->requestJson('POST', '/api/sign-ups/'.$martin.'/acceptance');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['accepted', ['self']], [$accepted['status'], array_keys(Typed::document($accepted['_links']))]);
        $this->signInAsThePersonOf($martin);
        $account = $this->requestJson('GET', '/api/me');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Atelier Martin', self::valueAt($account, 'organization', 'legalIdentity', 'corporateName'));
        $this->assertArrayHasKey('reviseMyOrganizationIdentity', Typed::document($account['_links']), 'the person administers the account');
    }

    public function testThePersonWhoseSignUpIsAcceptedFindsTheirProfileWithTheEmailTheySignUpWith(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $this->requestJson('POST', '/api/sign-ups/'.$martin.'/acceptance');

        $this->signInAsThePersonOf($martin);
        $this->assertSame('julie@exemple.fr', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    public function testTheSuperAdministratorAttachesASignUpToAnAccountWhichThePersonJoinsWithTheChosenRoles(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $attached = $this->requestJson('POST', '/api/sign-ups/'.$martin.'/attachment', ['account' => DemoData::SOLEAN_IT, 'roles' => ['prospector']]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['accepted', ['self']], [$attached['status'], array_keys(Typed::document($attached['_links']))]);
        $this->signInAsThePersonOf($martin);
        $account = $this->requestJson('GET', '/api/me');
        $this->assertResponseIsSuccessful();
        $links = Typed::document($account['_links']);
        $this->assertSame(
            ['SOLEAN IT', true, false, false],
            [self::valueAt($account, 'organization', 'legalIdentity', 'corporateName'), isset($links['startProspecting']), isset($links['collect']), isset($links['changeMyOrganizationLogo'])],
            'the person prospects in the account, without the personal data and without administering it',
        );
    }

    public function testThePersonAttachedToAnAccountFindsTheirProfileWithTheEmailTheySignUpWith(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $this->requestJson('POST', '/api/sign-ups/'.$martin.'/attachment', ['account' => DemoData::SOLEAN_IT, 'roles' => ['prospector']]);

        $this->signInAsThePersonOf($martin);
        $account = $this->requestJson('GET', '/api/me');
        $this->assertSame(['firstName' => null, 'lastName' => null], $account['name']);
        $this->assertSame('julie@exemple.fr', self::valueAt($account, 'contactDetails', 'email'));
    }

    public function testAnAttachmentNamesTheAccountByItsId(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('POST', '/api/sign-ups/'.$martin.'/attachment', ['account' => 'SOLEAN IT', 'roles' => ['prospector']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['account', 'This is not a valid UUID.', ['{{ value }}' => '"SOLEAN IT"']], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'violations', 0, 'title'), self::valueAt($problem, 'violations', 0, 'parameters')]);
    }

    public function testAnAttachmentNamesTheRolesByTheirNamesInTheApi(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('POST', '/api/sign-ups/'.$martin.'/attachment', ['account' => DemoData::SOLEAN_IT, 'roles' => ['prospector', 'ROLE_ADMIN']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['roles[1]', 'The value you selected is not a valid choice.', ['{{ value }}' => '"ROLE_ADMIN"', '{{ choices }}' => '"prospector", "personalData", "administrator"']], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'violations', 0, 'title'), self::valueAt($problem, 'violations', 0, 'parameters')]);
    }

    public function testASignUpAcceptedIsNoLongerToValidate(): void
    {
        $martin = $this->aConfirmedSignUp('julie@exemple.fr', 'Atelier Martin');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->requestJson('POST', '/api/sign-ups/'.$martin.'/acceptance');

        $this->assertSame([], self::recordsAt($this->requestJson('GET', '/api/sign-ups'), 'items'));
    }

    public function testAnUnknownSignUpIsNotFound(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('GET', '/api/sign-ups/'.self::newIdentity());

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownSignUp', $problem['reason']);
    }

    public function testAnUnknownListIsRefused(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('GET', '/api/sign-ups?list=accepted');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('list', self::valueAt($problem, 'violations', 0, 'propertyPath'));
    }

    /**
     * @param array<string, mixed> $signUp
     *
     * @return list<mixed>
     */
    private static function summaryOf(array $signUp): array
    {
        return [
            $signUp['id'],
            self::valueAt($signUp, 'organization', 'corporateName'),
            self::valueAt($signUp, 'organization', 'form'),
            $signUp['email'],
            $signUp['status'],
            $signUp['attempts'],
            self::valueAt($signUp, '_links', 'self', 'href'),
        ];
    }

    private function signInAsThePersonOf(string $signUp): void
    {
        $pool = self::service(UserPool::class);
        $tokens = Typed::document(self::service(CognitoIdentityProviderClient::class)->adminInitiateAuth([
            'UserPoolId' => $pool->id(),
            'ClientId' => $pool->clientId(),
            'AuthFlow' => 'ADMIN_USER_PASSWORD_AUTH',
            'AuthParameters' => ['USERNAME' => $signUp, 'PASSWORD' => self::A_VALID_PASSWORD],
        ])['AuthenticationResult']);

        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.Typed::string($tokens['AccessToken']));
    }

    private function aConfirmedSignUp(string $email, string $corporateName): string
    {
        $id = $this->signUp($email, $corporateName);
        $this->requestJson('POST', sprintf('/api/sign-ups/%s/confirmation', $id), ['code' => self::THE_CODE_EMAILED]);

        return $id;
    }

    private function signUp(string $email, string $corporateName): string
    {
        return Typed::string($this->requestJson('POST', '/api/sign-ups', ['corporateName' => $corporateName, 'form' => 'SARL', 'email' => $email, 'password' => self::A_VALID_PASSWORD])['id'] ?? null);
    }
}
