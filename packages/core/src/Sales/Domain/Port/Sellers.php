<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The account of the member who acts on opportunities, as Accounts knows them (ADR 0045).
 */
interface Sellers
{
    /**
     * @throws UnknownMember
     */
    public function accountOf(MemberId $member): AccountId;
}
