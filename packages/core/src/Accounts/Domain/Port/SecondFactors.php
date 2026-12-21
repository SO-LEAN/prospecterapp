<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Port: authentication keeps the second factor a member signs in with, outside the core.
 */
interface SecondFactors
{
    #[\NoDiscard]
    public function isOn(MemberId $member): bool;

    /**
     * The member signs in with their password alone until they add a new second factor.
     */
    public function reset(MemberId $member): void;
}
