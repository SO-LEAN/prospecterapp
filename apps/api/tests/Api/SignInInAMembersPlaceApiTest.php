<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Demo\DemoCredentials;
use App\SignIn\AuthenticatorApps;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Aws\Result;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * In a member's place, the super administrator recovers the member's sign-in: they change the member's email without
 * a code, set a new password, turn the authenticator app off and sign the member out everywhere, through the API's
 * admin calls on the member's user. The member themselves changes their email with a code, and does the rest on the
 * user pool, with their own token (ADR 0032, 0232, 0262, amended).
 */
#[Group('api')]
class SignInInAMembersPlaceApiTest extends ApiTestCase
{
    use ReadsResources;
    /** In microseconds. */
    private const int ONE_SECOND_AND_A_MARGIN = 1_100_000;

    public function testTheSuperAdministratorChangesAMembersLoginEmailInTheirPlace(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $super = $this->memberIdOf($this->aSuperAdministrator('super-administrator'));
        $this->login('super-administrator');
        $this->inThePlaceOf('member');

        $this->requestJson('PATCH', '/api/me/sign-in/login-email', ['email' => 'julie@exemple.fr']);

        $this->assertResponseIsSuccessful();
        $this->assertSame($member, self::service(Credentials::class)->memberSigningInWith('julie@exemple.fr'));
        $this->assertSame($super, self::service(Credentials::class)->memberSigningInWith($super.'@solean-it.io'));
        $this->assertSame('julie@exemple.fr', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    public function testALoginEmailChangedInAMembersPlaceIsAValidEmail(): void
    {
        $this->aMemberOfAnotherAccount('member');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $problem = $this->requestJson('PATCH', '/api/me/sign-in/login-email', ['email' => 'not an email']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['email'], $this->violatedFields($problem));
    }

    public function testALoginEmailChangedInAMembersPlaceIsNotOneAnotherMemberSignsInWith(): void
    {
        $this->aMemberOfAnotherAccount('member');
        $super = $this->memberIdOf($this->aSuperAdministrator('super-administrator'));
        $this->login('super-administrator');
        $this->inThePlaceOf('member');

        $problem = $this->requestJson('PATCH', '/api/me/sign-in/login-email', ['email' => $super.'@solean-it.io']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['email'], $this->violatedFields($problem));
    }

    public function testInAMembersPlaceNoCodeIsSentToTheMember(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change', ['email' => 'julie@exemple.fr']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
        $this->assertSame($member, self::service(Credentials::class)->memberSigningInWith($member.'@another.test'));
    }

    /**
     * Cognito would verify the code with the super administrator's own token, so on the super administrator.
     */
    public function testInAMembersPlaceNoCodeIsGiven(): void
    {
        $this->aMemberOfAnotherAccount('member');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $problem = $this->requestJson('POST', '/api/me/sign-in/email-change/confirmation', ['code' => '123456']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    public function testTheSuperAdministratorSetsANewPasswordInAMembersPlace(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'a long new password']);

        $this->assertResponseStatusCodeSame(204);
        $this->assertTrue($this->signsInWith($member.'@another.test', 'a long new password'));
    }

    public function testANewPasswordFollowsTheUserPoolsPolicy(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $problem = $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'short']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['password'], $this->violatedFields($problem));
        $this->assertFalse($this->signsInWith($member.'@another.test', 'short'));
    }

    public function testTheMemberThemselvesChangesTheirPasswordOnTheUserPoolOnly(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login('member');

        $problem = $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'a long new password']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
        $this->assertFalse($this->signsInWith($member.'@another.test', 'a long new password'));
    }

    public function testTheSuperAdministratorAsThemselvesSetsNoPasswordThroughTheApi(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('PUT', '/api/me/sign-in/password', ['password' => 'a long new password']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    public function testTheSuperAdministratorTurnsAMembersAuthenticatorAppOffInTheirPlace(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->anAuthenticatorAppIsOnFor($member);
        $this->assertTrue(self::service(AuthenticatorApps::class)->isOn($member), 'the app kept on before');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $this->requestJson('DELETE', '/api/me/sign-in/authenticator-app');

        $this->assertResponseStatusCodeSame(204);
        $this->assertFalse($this->asksACode($member.'@another.test'));
        $this->assertFalse(self::service(AuthenticatorApps::class)->isOn($member), 'the app kept on is forgotten');
    }

    public function testTheMemberThemselvesTurnsTheirAuthenticatorAppOffOnTheUserPoolOnly(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login('member');
        $this->anAuthenticatorAppIsOnFor($member);

        $problem = $this->requestJson('DELETE', '/api/me/sign-in/authenticator-app');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
        $this->assertTrue($this->asksACode($member.'@another.test'));
    }

    public function testTheSuperAdministratorSignsAMemberOutEverywhereInTheirPlace(): void
    {
        $this->aMemberOfAnotherAccount('member');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $ofTheMember = $this->tokensOf($this->memberIdOf('member'))['RefreshToken'];
        $ofTheSuperAdministrator = $this->tokensOf($this->memberIdOf('super-administrator'))['RefreshToken'];
        $this->waitForTheUserPoolsNextSecond();
        $this->inThePlaceOf('member');

        $this->requestJson('POST', '/api/me/sign-in/global-sign-out');

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame([false, true], [$this->renews($ofTheMember), $this->renews($ofTheSuperAdministrator)]);
    }

    public function testTheMemberThemselvesSignsOutEverywhereOnTheUserPoolOnly(): void
    {
        $this->login($this->aMemberOfAnotherAccount('member'));

        $problem = $this->requestJson('POST', '/api/me/sign-in/global-sign-out');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    public function testInAMembersPlaceTheirSignInLeadsToItsRecovery(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $signIn = $this->requestJson('GET', '/api/me/sign-in');

        $this->assertSame([
            'loginEmail' => $member.'@another.test',
            'authenticatorAppIsOn' => false,
            '_links' => [
                'self' => ['href' => '/api/me/sign-in', 'method' => 'GET'],
                'changeMyLoginEmail' => ['href' => '/api/me/sign-in/login-email', 'method' => 'PATCH'],
                'setMyPassword' => ['href' => '/api/me/sign-in/password', 'method' => 'PUT'],
                'signMeOutEverywhere' => ['href' => '/api/me/sign-in/global-sign-out', 'method' => 'POST'],
            ],
        ], $signIn);
    }

    public function testInAMembersPlaceTheirAuthenticatorAppIsTurnedOffWhileItIsOn(): void
    {
        $this->anAuthenticatorAppIsOnFor($this->memberIdOf($this->aMemberOfAnotherAccount('member')));
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member');

        $signIn = $this->requestJson('GET', '/api/me/sign-in');

        $this->assertTrue($signIn['authenticatorAppIsOn']);
        $this->assertSame(['href' => '/api/me/sign-in/authenticator-app', 'method' => 'DELETE'], self::valueAt($signIn, '_links', 'turnMyAuthenticatorAppOff'));
    }

    public function testTheMemberThemselvesIsLedToNoRecoveryOfTheirSignIn(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login('member');
        $this->anAuthenticatorAppIsOnFor($member);

        $signIn = $this->requestJson('GET', '/api/me/sign-in');

        $this->assertTrue($signIn['authenticatorAppIsOn']);
        $this->assertSame(['self', 'requestMyEmailChange', 'confirmMyEmailChange'], array_keys(self::recordAt($signIn, '_links')));
    }

    private function anAuthenticatorAppIsOnFor(string $member): void
    {
        self::service(CognitoIdentityProviderClient::class)->adminSetUserMFAPreference([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'Username' => $member,
            'SoftwareTokenMfaSettings' => ['Enabled' => true, 'PreferredMfa' => true],
        ]);
        $this->assertTrue($this->asksACode($member.'@another.test'), 'a code asked before');
    }

    private function asksACode(string $loginEmail): bool
    {
        return isset($this->signIn($loginEmail, DemoCredentials::PASSWORD)['ChallengeName']);
    }

    private function inThePlaceOf(string $reference): void
    {
        $this->client->setServerParameter('HTTP_X_SWITCH_USER', $this->memberIdOf($reference));
    }

    private function signsInWith(string $loginEmail, string $password): bool
    {
        try {
            $this->signIn($loginEmail, $password);

            return true;
        } catch (CognitoIdentityProviderException) {
            return false;
        }
    }

    private function signIn(string $loginEmail, string $password): Result
    {
        $pool = self::service(UserPool::class);

        return self::service(CognitoIdentityProviderClient::class)->adminInitiateAuth([
            'UserPoolId' => $pool->id(),
            'ClientId' => $pool->clientId(),
            'AuthFlow' => 'ADMIN_USER_PASSWORD_AUTH',
            'AuthParameters' => ['USERNAME' => $loginEmail, 'PASSWORD' => $password],
        ]);
    }

    /**
     * MiniStack revokes a refresh token only when it was issued in an earlier second than the global sign-out.
     */
    private function waitForTheUserPoolsNextSecond(): void
    {
        usleep(self::ONE_SECOND_AND_A_MARGIN);
    }

    private function renews(string $refreshToken): bool
    {
        $pool = self::service(UserPool::class);
        try {
            self::service(CognitoIdentityProviderClient::class)->adminInitiateAuth([
                'UserPoolId' => $pool->id(),
                'ClientId' => $pool->clientId(),
                'AuthFlow' => 'REFRESH_TOKEN_AUTH',
                'AuthParameters' => ['REFRESH_TOKEN' => $refreshToken],
            ]);

            return true;
        } catch (CognitoIdentityProviderException) {
            return false;
        }
    }
}
