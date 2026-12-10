<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\OpeningExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The exchanges an opportunity may be opened from, as Prospecting holds them (ADR 0045, 0263).
 */
interface OpeningExchanges
{
    /**
     * Null for an exchange of another account, or one erased.
     */
    public function exchange(AccountId $accountId, ExchangeId $exchange): ?OpeningExchange;
}
