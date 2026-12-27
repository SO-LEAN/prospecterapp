<?php

declare(strict_types=1);

namespace Tests\App\Api;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\CallsTheMcpServer;

/**
 * While their account requires a second factor, a member without an authenticator app reaches only their account and
 * their sign-in, which the SPA reads to have them add the app (ADR 0260). Their AIs reach nothing either.
 */
class SecondFactorRequirementApiTest extends ApiTestCase
{
    use CallsTheMcpServer;

    private const string REFUSAL = 'Your account requires a second factor: turn your authenticator app on.';

    public function testAMemberWithoutASecondFactorIsRefusedWhileTheAccountRequiresIt(): void
    {
        $this->theAccountRequiresASecondFactor();
        $this->login($this->aMemberOfTheFixtures('prospector', Role::User, Role::Prospector));

        $problem = $this->requestJson('GET', '/api/organizations');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('secondFactorRequired', $problem['reason']);
        $this->assertSame(self::REFUSAL, $problem['detail']);
    }

    public function testAMemberWithoutASecondFactorStillReadsTheirAccountAndTheirSignIn(): void
    {
        $this->theAccountRequiresASecondFactor();
        $this->login($this->aMemberOfTheFixtures('prospector', Role::User, Role::Prospector));

        $account = $this->requestJson('GET', '/api/me');
        $this->assertResponseIsSuccessful();
        $signIn = $this->requestJson('GET', '/api/me/sign-in');
        $this->assertResponseIsSuccessful();

        $this->assertTrue($account['twoFactorRequired']);
        $this->assertFalse($signIn['authenticatorAppIsOn']);
    }

    public function testAMemberWithASecondFactorIsLetIn(): void
    {
        $this->theAccountRequiresASecondFactor();
        $this->login($this->aMemberOfTheFixtures('prospector', Role::User, Role::Prospector));
        $this->turnTheAuthenticatorAppOnFor('prospector');

        $this->requestJson('GET', '/api/organizations');

        $this->assertResponseIsSuccessful();
    }

    public function testAMemberWithoutASecondFactorIsLetInWhileTheAccountDoesNotRequireIt(): void
    {
        $this->login($this->aMemberOfTheFixtures('prospector', Role::User, Role::Prospector));

        $this->requestJson('GET', '/api/organizations');

        $this->assertResponseIsSuccessful();
    }

    public function testTheSuperAdministratorInTheMembersPlaceIsLetIn(): void
    {
        $this->theAccountRequiresASecondFactor();
        $this->aMemberOfTheFixtures('prospector', Role::User, Role::Prospector);
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->turnTheAuthenticatorAppOnFor('super-administrator');
        $this->client->setServerParameter('HTTP_X_SWITCH_USER', $this->memberIdOf('prospector'));

        $this->requestJson('GET', '/api/organizations');

        $this->assertResponseIsSuccessful();
    }

    public function testTheAisOfAMemberWithoutASecondFactorAreRefused(): void
    {
        $this->theAccountRequiresASecondFactor();
        $this->login($this->aMemberOfTheFixtures('prospector', Role::User, Role::Prospector));

        $this->sendWithoutHandshake('get-me');

        $this->assertResponseStatusCodeSame(403);
        $problem = $this->responseData();
        $this->assertSame('secondFactorRequired', $problem['reason']);
    }

    private function theAccountRequiresASecondFactor(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::Admin));
        $this->requestJson('PUT', '/api/me/two-factor-requirement');
        $this->assertResponseIsSuccessful();
    }
}
