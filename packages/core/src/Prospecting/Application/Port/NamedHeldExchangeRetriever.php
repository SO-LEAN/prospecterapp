<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\NamedHeldExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface NamedHeldExchangeRetriever
{
    /**
     * @param list<ExchangeId> $ids
     *
     * @return list<NamedHeldExchange>
     */
    public function ofIds(AccountId $accountId, array $ids): array;

    /**
     * Soonest first.
     *
     * @return list<NamedHeldExchange>
     */
    public function plannedBy(AccountId $accountId, MemberId $holder, \DateTimeImmutable $from): array;
}
