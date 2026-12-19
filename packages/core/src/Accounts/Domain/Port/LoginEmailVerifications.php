<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Port: authentication verifies a new login email before the member signs in with it (ADR 0032). It keeps the change
 * pending, outside the core, until the member gives the code it sent.
 */
interface LoginEmailVerifications
{
    /**
     * The member still signs in with their current email until they give the code sent to the new one.
     */
    public function sendACodeTo(MemberId $member, Email $newEmail): void;
}
