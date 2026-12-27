<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Application\SalesCalendar\MySalesCalendar;
use Prospecter\Core\Accounts\Domain\Exception\RemovedMember;
use Prospecter\Core\Accounts\Domain\Exception\UnknownAccount;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface MySalesCalendarRetriever
{
    /**
     * @throws UnknownMember|RemovedMember|UnknownAccount
     */
    public function of(MemberId $me): MySalesCalendar;
}
