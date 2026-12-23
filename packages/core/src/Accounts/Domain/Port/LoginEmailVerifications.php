<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/** Authentication keeps the pending change outside the core until the member gives the code (ADR 0032). */
interface LoginEmailVerifications
{
    public function sendACodeTo(MemberId $member, Email $newEmail): void;
}
