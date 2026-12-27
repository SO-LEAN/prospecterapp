<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Domain\Port\LoginEmailHolders;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Authentication's login emails, as Accounts reads them: one store for both contexts, as Cognito is.
 */
final readonly class InMemoryLoginEmailHolders implements LoginEmailHolders
{
    public function __construct(private InMemoryLoginEmails $loginEmails)
    {
    }

    public function memberSigningInWith(Email $email): ?MemberId
    {
        return $this->loginEmails->holderOf($email);
    }
}
