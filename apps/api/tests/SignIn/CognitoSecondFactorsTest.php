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
 * Accounts asks Cognito to forget a member's second factor: the member signs in with their password alone again.
 */
final class CognitoSecondFactorsTest extends ApiTestCase
{
    public function testAResetSecondFactorIsNoLongerAskedForAtSignIn(): void
    {
        $member = self::newIdentity();
        self::service(Credentials::class)->register($member, 'camille@exemple.fr', 'analytical-engine');
        self::service(CognitoIdentityProviderClient::class)->adminSetUserMFAPreference([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'Username' => $member,
            'SoftwareTokenMfaSettings' => ['Enabled' => true, 'PreferredMfa' => true],
        ]);

        $this->assertTrue(self::service(AuthenticatorApps::class)->isOn($member), 'the app kept on before');

        new CognitoSecondFactors(self::service(AuthenticatorApps::class))->reset(new MemberId($member));

        $this->assertFalse(self::service(Credentials::class)->authenticatorAppIsOn($member));
        $this->assertFalse(self::service(AuthenticatorApps::class)->isOn($member), 'the app kept on is forgotten');
    }
}
