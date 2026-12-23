<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface HeldExchangeRetriever
{
    /**
     * @param list<ExchangeId> $ids
     *
     * @return list<HeldExchange>
     */
    public function ofIds(AccountId $accountId, array $ids): array;

    /**
     * Soonest first.
     *
     * @return list<HeldExchange>
     */
    public function plannedBy(AccountId $accountId, MemberId $holder, \DateTimeImmutable $from): array;
}
