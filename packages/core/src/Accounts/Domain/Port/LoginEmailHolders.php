<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/** Authentication keeps the login emails outside the core, a removed member's email included (ADR 0032). */
interface LoginEmailHolders
{
    public function memberSigningInWith(Email $email): ?MemberId;
}
