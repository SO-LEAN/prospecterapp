<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Port;

use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Port: which organizations an account prospects (ADR 0045, 0089). It asks Prospecting through its published service
 * `WhichAreProspectedService`.
 */
interface TaggableOrganizations
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationId> those the account prospects, in the given order
     */
    public function prospectedAmong(array $organizations, AccountId $accountId): array;
}
