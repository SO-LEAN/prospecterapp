<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Port: who signs in with an email. Authentication keeps the login emails, outside the core (ADR 0032), the email of
 * a member removed from their account included.
 */
interface LoginEmailHolders
{
    /**
     * None when nobody signs in with the email.
     */
    public function memberSigningInWith(Email $email): ?MemberId;
}
