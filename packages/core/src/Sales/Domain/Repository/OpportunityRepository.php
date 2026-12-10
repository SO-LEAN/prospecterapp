<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Repository;

use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OpportunityRepository
{
    /**
     * @throws UnknownOpportunity when the account has no opportunity with this id
     */
    public function get(AccountId $accountId, OpportunityId $id): Opportunity;

    /**
     * Null when the account has no opportunity with this id: a reaction then has nothing left to do.
     */
    public function find(AccountId $accountId, OpportunityId $id): ?Opportunity;

    public function save(Opportunity $opportunity): void;

    public function remove(Opportunity $opportunity): void;
}
