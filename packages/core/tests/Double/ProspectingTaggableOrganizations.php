<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Port\TaggableOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\KeptProspected;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspected;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspectedService;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089). Campaigns tags the organizations that Prospecting
 * says an account prospects. It asks about the whole set in one call.
 */
final readonly class ProspectingTaggableOrganizations implements TaggableOrganizations
{
    public function __construct(private WhichAreProspectedService $whichAreProspectedService)
    {
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    public function prospectedAmong(array $organizations, AccountId $accountId): array
    {
        $kept = new KeptProspected();
        ($this->whichAreProspectedService)(new WhichAreProspected(array_map(static fn (OrganizationId $organization): string => $organization->value, $organizations), $accountId->value), $kept);

        return array_values(array_filter($organizations, static fn (OrganizationId $organization): bool => in_array($organization->value, $kept->organizationIds, true)));
    }
}
