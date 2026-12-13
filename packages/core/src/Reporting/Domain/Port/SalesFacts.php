<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Port;

use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Port: the current facts of an account's opportunities, translated from Sales through its published service
 * `ListOpportunityFactsService` (ADR 0045, 0089, 0099).
 */
interface SalesFacts
{
    /**
     * @return iterable<OpportunityFact>
     */
    public function opportunitiesOf(AccountId $accountId): iterable;
}
