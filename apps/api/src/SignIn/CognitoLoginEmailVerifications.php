<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\Accounts\Domain\Port\LoginEmailVerifications;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Cognito verifies a member's new login email: the pool keeps the change pending and emails a code to the new address
 * (ADR 0032).
 */
final readonly class CognitoLoginEmailVerifications implements LoginEmailVerifications
{
    public function __construct(private Credentials $credentials)
    {
    }

    public function sendACodeTo(MemberId $member, Email $newEmail): void
    {
        $this->credentials->requestEmailChange($member->value, $newEmail->value);
    }
}
