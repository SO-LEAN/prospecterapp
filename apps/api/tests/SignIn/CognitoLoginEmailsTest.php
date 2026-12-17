<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\Credentials;
use Prospecter\Core\PersonalData\Domain\Port\LoginEmails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * PersonalData asks Cognito for the email a member signs in with, to start their profile with it.
 */
final class CognitoLoginEmailsTest extends ApiTestCase
{
    public function testAMemberSignsInWithTheEmailTheirCredentialsHold(): void
    {
        $member = self::newIdentity();
        self::service(Credentials::class)->register($member, 'camille@exemple.fr', 'analytical-engine');

        $this->assertEquals(new Email('camille@exemple.fr'), self::service(LoginEmails::class)->of(new MemberId($member)));
    }

    public function testAMemberWithoutCredentialsYetHasNoLoginEmail(): void
    {
        $this->assertNull(self::service(LoginEmails::class)->of(new MemberId(self::newIdentity())));
    }
}
