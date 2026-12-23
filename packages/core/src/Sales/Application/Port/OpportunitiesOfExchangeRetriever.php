<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OpportunitiesOfExchangeRetriever
{
    /**
     * @return list<string> the opportunities' ids
     */
    public function linking(AccountId $accountId, ExchangeId $exchange): array;
}
