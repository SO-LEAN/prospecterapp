<?php

declare(strict_types=1);

namespace App\Opportunities;

use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\KeptOrganizationNames;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\NameOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\NameOrganizationsService;
use Prospecter\Core\Prospecting\Contract\Service\NameOrganizations\OrganizationNameResponse;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/**
 * Names the opportunities' organizations as Prospecting names them when the API answers (ADR 0263). Sales keeps only
 * their ids. An organization the account no longer prospects has no name.
 */
final readonly class OrganizationNames
{
    public function __construct(private NameOrganizationsService $nameOrganizations)
    {
    }

    /**
     * @param list<OpportunitySheet> $opportunities all of one account
     *
     * @return array<string, string> by organization id
     */
    public function ofOpportunities(array $opportunities): array
    {
        $first = $opportunities[0] ?? null;

        return null === $first ? [] : $this->of($first->accountId, array_merge(...array_map(
            static fn (OpportunitySheet $opportunity): array => array_filter([$opportunity->organizationId, $opportunity->endClientId]),
            $opportunities,
        )));
    }

    /**
     * @param list<string> $organizationIds
     *
     * @return array<string, string> by organization id
     */
    public function of(string $accountId, array $organizationIds): array
    {
        $kept = new KeptOrganizationNames();
        ($this->nameOrganizations)(new NameOrganizations($accountId, array_values(array_unique($organizationIds))), $kept);

        return array_column(array_map(static fn (OrganizationNameResponse $organization): array => [$organization->organizationId, $organization->name], $kept->organizations), 1, 0);
    }
}
