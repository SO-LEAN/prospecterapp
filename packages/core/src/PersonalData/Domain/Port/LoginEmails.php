<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Port: the email each member signs in with. Authentication keeps it, outside the core (ADR 0032).
 */
interface LoginEmails
{
    /**
     * None while the member has no credentials yet.
     */
    public function of(MemberId $member): ?Email;
}
