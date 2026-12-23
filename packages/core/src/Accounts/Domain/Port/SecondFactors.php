<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface SecondFactors
{
    #[\NoDiscard]
    public function isOn(MemberId $member): bool;

    public function reset(MemberId $member): void;
}
