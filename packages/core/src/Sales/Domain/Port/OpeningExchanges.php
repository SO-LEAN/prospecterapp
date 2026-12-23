<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\OpeningExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OpeningExchanges
{
    public function exchange(AccountId $accountId, ExchangeId $exchange): ?OpeningExchange;
}
