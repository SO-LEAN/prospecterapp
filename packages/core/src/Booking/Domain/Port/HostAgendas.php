<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Port;

use Prospecter\Core\Booking\Domain\Model\PlannedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface HostAgendas
{
    /**
     * @return list<PlannedExchange> the exchanges that start at `from` or later
     */
    public function plannedExchangesOf(AccountId $accountId, MemberId $host, \DateTimeImmutable $from): array;
}
