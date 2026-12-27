<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface PublishedExchangeFacts
{
    /**
     * @return iterable<ExchangeFact>
     */
    public function of(AccountId $accountId): iterable;
}
