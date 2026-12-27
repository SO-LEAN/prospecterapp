<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\KeptProspected;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspected;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspectedService;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089, 0263). Sales asks Prospecting which of the
 * organizations an opportunity names the account prospects, in one call.
 */
final readonly class ProspectingDealOrganizations implements DealOrganizations
{
    public function __construct(private WhichAreProspectedService $whichAreProspectedService)
    {
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    public function prospectedAmong(AccountId $accountId, array $organizations): array
    {
        $kept = new KeptProspected();
        ($this->whichAreProspectedService)(new WhichAreProspected(array_map(static fn (OrganizationId $organization): string => $organization->value, $organizations), $accountId->value), $kept);

        return array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $kept->organizationIds);
    }
}
