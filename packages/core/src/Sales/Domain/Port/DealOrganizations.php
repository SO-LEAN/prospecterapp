<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Port;

use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The organizations an account prospects, with their names, as Prospecting gives them (ADR 0045, 0263).
 */
interface DealOrganizations
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return array<string, string> the name of each organization the account prospects among those asked, by its id
     */
    public function namesAmong(AccountId $accountId, array $organizations): array;
}
