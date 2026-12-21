<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\AuthenticatorApps;
use App\SignIn\CognitoSecondFactors;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * Accounts asks Cognito whether a member's authenticator app is on, and has Cognito forget a member's second factor.
 * The member then signs in with their password alone again.
 */
final class CognitoSecondFactorsTest extends ApiTestCase
{
    public function testAMemberWhoTurnedTheirAuthenticatorAppOnHasASecondFactor(): void
    {
        $member = $this->aMemberWithTheirAuthenticatorAppOn();

        $this->assertTrue(new CognitoSecondFactors(self::service(AuthenticatorApps::class))->isOn(new MemberId($member)));
    }

    public function testAMemberWhoNeverTurnedTheirAuthenticatorAppOnHasNoSecondFactor(): void
    {
        $member = self::newIdentity();
        self::service(Credentials::class)->register($member, 'camille@exemple.fr', 'analytical-engine');

        $this->assertFalse(new CognitoSecondFactors(self::service(AuthenticatorApps::class))->isOn(new MemberId($member)));
    }

    public function testAMemberWithoutCredentialsYetHasNoSecondFactor(): void
    {
        $this->assertFalse(new CognitoSecondFactors(self::service(AuthenticatorApps::class))->isOn(new MemberId(self::newIdentity())));
    }

    public function testAResetSecondFactorIsNoLongerAskedForAtSignIn(): void
    {
        $member = $this->aMemberWithTheirAuthenticatorAppOn();

        $this->assertTrue(self::service(AuthenticatorApps::class)->isOn($member), 'the app kept on before');

        new CognitoSecondFactors(self::service(AuthenticatorApps::class))->reset(new MemberId($member));

        $this->assertFalse(self::service(Credentials::class)->authenticatorAppIsOn($member));
        $this->assertFalse(self::service(AuthenticatorApps::class)->isOn($member), 'the app kept on is forgotten');
    }

    private function aMemberWithTheirAuthenticatorAppOn(): string
    {
        $member = self::newIdentity();
        self::service(Credentials::class)->register($member, 'camille@exemple.fr', 'analytical-engine');
        self::service(CognitoIdentityProviderClient::class)->adminSetUserMFAPreference([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'Username' => $member,
            'SoftwareTokenMfaSettings' => ['Enabled' => true, 'PreferredMfa' => true],
        ]);

        return $member;
    }
}
