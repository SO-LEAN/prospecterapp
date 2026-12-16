<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When the exchanges linked to opportunities are held, as Prospecting holds them (ADR 0045).
 */
interface ExchangeMomentsRetriever
{
    /**
     * @param list<string> $exchangeIds
     *
     * @return array<string, \DateTimeImmutable> by exchange id, the moment each exchange was or will be held. A cancelled
     *                                           exchange, an erased one and one of another account have none
     */
    public function momentsOf(AccountId $accountId, array $exchangeIds): array;
}
