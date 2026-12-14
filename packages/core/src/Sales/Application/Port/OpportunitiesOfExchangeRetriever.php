<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The opportunities a reaction applies an exchange's fact to.
 */
interface OpportunitiesOfExchangeRetriever
{
    /**
     * @return list<string> the ids of the account's opportunities whose timeline shows the exchange
     */
    public function linking(AccountId $accountId, ExchangeId $exchange): array;
}
