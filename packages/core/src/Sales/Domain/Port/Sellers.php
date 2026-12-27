<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface Sellers
{
    /**
     * @throws UnknownMember
     */
    public function accountOf(MemberId $member): AccountId;
}
