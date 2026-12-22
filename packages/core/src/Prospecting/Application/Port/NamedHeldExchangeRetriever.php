<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\NamedHeldExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the exchanges as their holders hold them, named by the organizations that keep them, without restoring them
 * (ADR 0088). An organization the account stopped prospecting is gone before its exchanges stop being kept for it, so
 * it names none. An exchange no organization keeps any more is about to be erased, so it is left out
 * (`NamedHeldExchange::isStillKept()`).
 */
interface NamedHeldExchangeRetriever
{
    /**
     * Returns the account's exchanges among these ids, in no particular order.
     *
     * @param list<ExchangeId> $ids
     *
     * @return list<NamedHeldExchange>
     */
    public function ofIds(AccountId $accountId, array $ids): array;

    /**
     * Returns the account's exchanges that the holder still has planned at `from` or later, soonest first.
     *
     * @return list<NamedHeldExchange>
     */
    public function plannedBy(AccountId $accountId, MemberId $holder, \DateTimeImmutable $from): array;
}
