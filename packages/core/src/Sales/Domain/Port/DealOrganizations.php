<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The organizations an account prospects, as Prospecting says (ADR 0045, 0263). An opportunity deals only with them.
 */
interface DealOrganizations
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationId> those the account prospects, among those asked
     */
    public function prospectedAmong(AccountId $accountId, array $organizations): array;
}
