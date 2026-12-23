<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Port;

use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\HeldExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface HeldExchanges
{
    /**
     * None once the exchange is erased.
     */
    public function find(AccountId $accountId, ExchangeId $id): ?HeldExchange;

    /**
     * The exchanges that the holder still has planned from `from` on, the soonest first.
     *
     * @return list<HeldExchange>
     */
    public function plannedBy(AccountId $accountId, MemberId $holder, \DateTimeImmutable $from): array;
}
