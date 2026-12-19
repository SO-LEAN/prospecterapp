<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Demo\DemoData;
use App\Shared\Typed;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * Where the members sign in, and what a member signs in with, changed with an access token of its own; the
 * user pool of MiniStack checks it for real (ADR 0052).
 */
#[Group('api')]
class SignInTest extends ApiTestCase
{
    use ReadsResources;

    private const string THE_CODE_EMAILED = '123456';

    public function testTheSpaFindsWhereToSignInBeforeAnyoneIs(): void
    {
        $userPool = $this->requestJson('GET', '/api/user-pool');

        $this->assertResponseIsSuccessful();
        $this->assertSame(self::service(UserPool::class)->id(), $userPool['userPoolId']);
        $this->assertSame(self::service(UserPool::class)->clientId(), $userPool['clientId']);
        $this->assertSame('eu-west-3', $userPool['region']);
    }

    public function testILinkToTheChangesOfWhatISignInWith(): void
    {
        $this->login();

        $signIn = $this->requestJson('GET', '/api/me/sign-in');

        $this->assertSame('prospector@solean-it.io', $signIn['loginEmail']);
        $this->assertSame(['href' => '/api/me/sign-in/login-email', 'method' => 'PATCH'], self::valueAt($signIn, '_links', 'changeMyLoginEmail'));
        $this->assertSame(['href' => '/api/me/sign-in/email-change', 'method' => 'POST'], self::valueAt($signIn, '_links', 'requestMyEmailChange'));
        $this->assertSame(['href' => '/api/me/sign-in/email-change/confirmation', 'method' => 'POST'], self::valueAt($signIn, '_links', 'confirmMyEmailChange'));
        $this->assertArrayNotHasKey('changeMyPassword', self::recordAt($signIn, '_links'));
    }

    public function testIChangeMyLoginEmailAndSignInWithIt(): void
    {
        $this->login();

        $this->assertSame('ada@solean-it.io', self::valueAt($this->requestJson('PATCH', '/api/me/sign-in/login-email', ['email' => 'ada@solean-it.io']), 'loginEmail'));
        $this->assertSame(DemoData::PROSPECTOR, self::service(Credentials::class)->memberSigningInWith('ada@solean-it.io'));
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('prospector@solean-it.io'));
    }

    public function testISignInWithMyEmailUntilIGiveTheCodeSentToTheNewOne(): void
    {
        $this->login();

        $signIn = $this->requestJson('POST', '/api/me/sign-in/email-change', ['email' => 'ada@solean-it.io']);

        $this->assertResponseStatusCodeSame(202);
        $this->assertSame('prospector@solean-it.io', $signIn['loginEmail']);
        $this->assertSame(DemoData::PROSPECTOR, self::service(Credentials::class)->memberSigningInWith('prospector@solean-it.io'));
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('ada@solean-it.io'));
    }

    public function testISignInWithMyNewEmailOnceIGiveTheCodeAndMyColleaguesSeeIt(): void
    {
        $this->login();
        $this->requestJson('POST', '/api/me/sign-in/email-change', ['email' => 'ada@solean-it.io']);

        $signIn = $this->requestJson('POST', '/api/me/sign-in/email-change/confirmation', ['code' => self::THE_CODE_EMAILED]);

        $this->assertResponseIsSuccessful();
        $this->assertSame('ada@solean-it.io', $signIn['loginEmail']);
        $this->assertSame(DemoData::PROSPECTOR, self::service(Credentials::class)->memberSigningInWith('ada@solean-it.io'));
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('prospector@solean-it.io'));
        $this->login('assistant-user');
        $this->assertSame('ada@solean-it.io', self::valueAt($this->requestJson('GET', '/api/me/team'), 'members', 0, 'email'));
    }

    public function testAWrongCodeLeavesMyEmailAsItIs(): void
    {
        $this->login();
        $this->requestJson('POST', '/api/me/sign-in/email-change', ['email' => 'ada@solean-it.io']);

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change/confirmation', ['code' => '000000']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['code', 'codeMismatch'], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'reason')]);
        $this->assertSame(DemoData::PROSPECTOR, self::service(Credentials::class)->memberSigningInWith('prospector@solean-it.io'));
    }

    /**
     * As the assistant, whom no test asks a change for: a change asked by an earlier test stays pending on the pool,
     * which the demonstration's members get back without it.
     */
    public function testACodeNobodyAskedForIsToldAsExpired(): void
    {
        $this->login('assistant-user');

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change/confirmation', ['code' => self::THE_CODE_EMAILED]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['code', 'emailCodeExpired'], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'reason')]);
    }

    public function testACodeIsGiven(): void
    {
        $this->login();

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change/confirmation', ['code' => '']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('code', self::valueAt($problem, 'violations', 0, 'propertyPath'));
    }

    public function testANewEmailIsNotOneAnotherMemberSignsInWith(): void
    {
        $this->login();

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change', ['email' => 'assistant@solean-it.io']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['email', 'loginEmailTaken'], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'reason')]);
    }

    public function testANewEmailIsNotTheOneISignInWith(): void
    {
        $this->login('assistant-user');

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change', ['email' => 'assistant@solean-it.io']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['email', 'sameLoginEmail'], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'reason')]);
    }

    public function testANewEmailIsAValidEmail(): void
    {
        $this->login();

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change', ['email' => 'not an email']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('email', self::valueAt($problem, 'violations', 0, 'propertyPath'));
    }

    public function testALoginEmailIsAValidEmail(): void
    {
        $this->login();

        $problem = $this->requestJson('PATCH', '/api/me/sign-in/login-email', ['email' => 'not an email']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('email', self::valueAt($problem, 'violations', 0, 'propertyPath'));
    }

    public function testALoginEmailIsUniqueOnThePlatform(): void
    {
        $this->login();

        $problem = $this->requestJson('PATCH', '/api/me/sign-in/login-email', ['email' => 'assistant@solean-it.io']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('email', self::valueAt($problem, 'violations', 0, 'propertyPath'));
    }

    public function testThePasswordChangesOnTheUserPoolAloneWhichChecksTheCurrentOne(): void
    {
        $this->login();

        $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'a long new password']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertTrue($this->signsInWith('password'));
    }

    public function testAMemberWhoForgotTheirPasswordRecoversItByTheirVerifiedEmail(): void
    {
        $pool = Typed::document(self::service(CognitoIdentityProviderClient::class)->describeUserPool(['UserPoolId' => self::service(UserPool::class)->id()])['UserPool']);

        $this->assertSame(['RecoveryMechanisms' => [['Priority' => 1, 'Name' => 'verified_email']]], $pool['AccountRecoverySetting']);
    }

    public function testANewEmailSignsInOnlyOnceVerified(): void
    {
        $pool = Typed::document(self::service(CognitoIdentityProviderClient::class)->describeUserPool(['UserPoolId' => self::service(UserPool::class)->id()])['UserPool']);

        $this->assertSame(['AttributesRequireVerificationBeforeUpdate' => ['email']], $pool['UserAttributeUpdateSettings']);
    }

    public function testTheCodeIsEmailedInFrench(): void
    {
        $pool = Typed::document(self::service(CognitoIdentityProviderClient::class)->describeUserPool(['UserPoolId' => self::service(UserPool::class)->id()])['UserPool']);

        $this->assertSame('CONFIRM_WITH_CODE', self::valueAt($pool, 'VerificationMessageTemplate', 'DefaultEmailOption'));
        $this->assertSame('Votre code Prospecter', self::valueAt($pool, 'VerificationMessageTemplate', 'EmailSubject'));
        $this->assertSame('Votre code Prospecter : {####}', self::valueAt($pool, 'VerificationMessageTemplate', 'EmailMessage'));
    }

    public function testAMemberMayAddACodeFromAnAuthenticatorAppToTheirPassword(): void
    {
        $mfa = Typed::document(self::service(CognitoIdentityProviderClient::class)->getUserPoolMfaConfig(['UserPoolId' => self::service(UserPool::class)->id()])->toArray());

        $this->assertSame('OPTIONAL', $mfa['MfaConfiguration']);
        $this->assertTrue(self::valueAt($mfa, 'SoftwareTokenMfaConfiguration', 'Enabled'));
    }

    private function signsInWith(string $password): bool
    {
        $pool = self::service(UserPool::class);

        try {
            self::service(CognitoIdentityProviderClient::class)->adminInitiateAuth([
                'UserPoolId' => $pool->id(),
                'ClientId' => $pool->clientId(),
                'AuthFlow' => 'ADMIN_USER_PASSWORD_AUTH',
                'AuthParameters' => ['USERNAME' => 'prospector@solean-it.io', 'PASSWORD' => $password],
            ]);

            return true;
        } catch (CognitoIdentityProviderException) {
            return false;
        }
    }
}
