<?php

declare(strict_types=1);

namespace App\SignIn;

use Prospecter\Core\Accounts\Domain\Port\LoginEmailHolders;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Who signs in with an email, as Cognito keeps it: the user named by their member id, a disabled one included (ADR
 * 0032, 0075).
 */
final readonly class CognitoLoginEmailHolders implements LoginEmailHolders
{
    public function __construct(private Credentials $credentials)
    {
    }

    public function memberSigningInWith(Email $email): ?MemberId
    {
        $member = $this->credentials->memberSigningInWith($email->value);

        return null === $member ? null : new MemberId($member);
    }
}
