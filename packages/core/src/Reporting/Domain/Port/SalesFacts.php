<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Port;

use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface SalesFacts
{
    /**
     * @return iterable<OpportunityFact>
     */
    public function opportunitiesOf(AccountId $accountId): iterable;
}
