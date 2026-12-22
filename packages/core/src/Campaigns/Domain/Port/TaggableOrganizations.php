<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface TaggableOrganizations
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationId> in the given order
     */
    public function prospectedAmong(array $organizations, AccountId $accountId): array;
}
