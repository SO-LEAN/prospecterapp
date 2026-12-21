<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\NamedOrganizations;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads given organizations as a list shows them, without restoring them (ADR 0088).
 */
interface OrganizationSummaryRetriever
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<FoundOrganization> in the given order, without the organizations the account does not prospect
     */
    public function summariesOf(AccountId $accountId, array $organizations): array;

    /**
     * Returns the organizations the account prospects among those given, as `summariesOf()` does.
     *
     * @param list<OrganizationId> $organizations
     */
    public function named(AccountId $accountId, array $organizations): NamedOrganizations;
}
