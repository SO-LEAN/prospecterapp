<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface DealOrganizations
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationId>
     */
    public function prospectedAmong(AccountId $accountId, array $organizations): array;
}
