<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\SalesCalendar\MySalesCalendar;
use Prospecter\Core\Accounts\Domain\Exception\RemovedMember;
use Prospecter\Core\Accounts\Domain\Exception\UnknownAccount;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads a member's sales calendar: their account's postal code, without restoring the account (ADR 0088), and the
 * school holidays last synchronized, which every account reads. A removed member has no account any more (ADR 0075).
 */
interface MySalesCalendarRetriever
{
    /**
     * @throws UnknownMember|RemovedMember|UnknownAccount
     */
    public function of(MemberId $me): MySalesCalendar;
}
