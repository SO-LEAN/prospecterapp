<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\AuthenticatorApps;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Tests\App\Base\ApiTestCase;

/**
 * Whether a member signs in with an authenticator app, as Cognito says. A yes is kept a few minutes, so that a member
 * whose account requires the app costs no call to Cognito on each request. A no is never kept: the member turns the
 * app on on the user pool, and the API learns it at their next request.
 */
final class AuthenticatorAppsTest extends ApiTestCase
{
    private ArrayAdapter $kept;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kept = new ArrayAdapter();
    }

    public function testAMemberWithoutTheAppHasNone(): void
    {
        $member = $this->aMember();

        $this->assertFalse($this->apps()->isOn($member));
    }

    public function testAMemberWhoTurnsTheAppOnHasItAtOnce(): void
    {
        $member = $this->aMember();
        $this->apps()->isOn($member);
        $this->turnTheAppOn($member, true);

        $this->assertTrue($this->apps()->isOn($member));
    }

    public function testTheAppKeptOnIsNotAskedForAgain(): void
    {
        $member = $this->aMember();
        $this->turnTheAppOn($member, true);
        $this->apps()->isOn($member);
        $this->turnTheAppOn($member, false);

        $this->assertTrue($this->apps()->isOn($member));
    }

    public function testTheAppTurnedOffThroughTheApiIsOffAtOnce(): void
    {
        $member = $this->aMember();
        $this->turnTheAppOn($member, true);
        $this->apps()->isOn($member);

        $this->apps()->turnOff($member);

        $this->assertFalse($this->apps()->isOn($member));
        $this->assertFalse(self::service(Credentials::class)->authenticatorAppIsOn($member));
    }

    private function apps(): AuthenticatorApps
    {
        return new AuthenticatorApps(self::service(Credentials::class), $this->kept);
    }

    private function aMember(): string
    {
        $member = self::newIdentity();
        self::service(Credentials::class)->register($member, sprintf('%s@exemple.fr', $member), 'analytical-engine');

        return $member;
    }

    private function turnTheAppOn(string $member, bool $on): void
    {
        self::service(CognitoIdentityProviderClient::class)->adminSetUserMFAPreference([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'Username' => $member,
            'SoftwareTokenMfaSettings' => ['Enabled' => $on, 'PreferredMfa' => $on],
        ]);
    }
}
