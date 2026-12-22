<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The current facts of an account's exchanges, as Prospecting gives them through its published service
 * `ListExchangeFactsService` (ADR 0045, 0089, 0217).
 */
interface PublishedExchangeFacts
{
    /**
     * @return iterable<ExchangeFact>
     */
    public function of(AccountId $accountId): iterable;
}
