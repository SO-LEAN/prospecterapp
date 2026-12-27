<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\CognitoLoginEmailVerifications;
use App\SignIn\Credentials;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * Accounts asks Cognito to verify a member's new email: the member keeps signing in with their current one until they
 * give the code Cognito sent.
 */
final class CognitoLoginEmailVerificationsTest extends ApiTestCase
{
    public function testTheMemberStillSignsInWithTheirEmailUntilTheyGiveTheCode(): void
    {
        $member = self::newIdentity();
        self::service(Credentials::class)->register($member, 'camille@exemple.fr', 'analytical-engine');

        new CognitoLoginEmailVerifications(self::service(Credentials::class))->sendACodeTo(new MemberId($member), new Email('camille.martin@exemple.fr'));

        $this->assertSame('camille@exemple.fr', self::service(Credentials::class)->loginEmailOf($member));
        $this->assertSame($member, self::service(Credentials::class)->memberSigningInWith('camille@exemple.fr'));
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('camille.martin@exemple.fr'));
    }
}
