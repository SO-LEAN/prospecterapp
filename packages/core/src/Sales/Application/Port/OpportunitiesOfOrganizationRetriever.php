<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OpportunitiesOfOrganizationRetriever
{
    /**
     * @return list<string> the opportunities' ids, open or closed
     */
    public function dealingWith(AccountId $accountId, OrganizationId $organization): array;
}
