<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\KeptOrganizationNames;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\NameOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\NameOrganizationsService;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\OrganizationNameResponse;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089, 0263). Sales asks Prospecting the names of the
 * organizations an opportunity names, in one call.
 */
final readonly class ProspectingDealOrganizations implements DealOrganizations
{
    public function __construct(private NameOrganizationsService $nameOrganizationsService)
    {
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    public function namesAmong(AccountId $accountId, array $organizations): array
    {
        $kept = new KeptOrganizationNames();
        ($this->nameOrganizationsService)(new NameOrganizations($accountId->value, array_map(static fn (OrganizationId $organization): string => $organization->value, $organizations)), $kept);

        return array_column(array_map(static fn (OrganizationNameResponse $organization): array => [$organization->organizationId, $organization->name], $kept->organizations), 1, 0);
    }
}
