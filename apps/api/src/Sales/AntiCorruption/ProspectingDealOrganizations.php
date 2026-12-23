<?php

declare(strict_types=1);

namespace App\Sales\AntiCorruption;

use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\KeptProspected;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspected;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspectedService;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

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
