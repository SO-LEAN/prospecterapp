<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Repository;

use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OpportunityRepository
{
    /**
     * An opportunity of another account is unknown.
     */
    public function find(AccountId $accountId, OpportunityId $id): ?Opportunity;

    public function save(Opportunity $opportunity): void;

    public function remove(Opportunity $opportunity): void;
}
