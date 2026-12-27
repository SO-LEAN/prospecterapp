<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Organization\NamedOrganizations;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface OrganizationSummaryRetriever
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<FoundOrganization> in the given order
     */
    public function summariesOf(AccountId $accountId, array $organizations): array;

    /**
     * @param list<OrganizationId> $organizations
     */
    public function named(AccountId $accountId, array $organizations): NamedOrganizations;
}
