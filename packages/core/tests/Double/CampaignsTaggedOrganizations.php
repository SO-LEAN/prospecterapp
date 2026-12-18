<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\KeptOrganizationsCarryingTags;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTags;
use Prospecter\Core\Campaigns\Contract\Service\WhichOrganizationsCarryTheseTags\WhichOrganizationsCarryTheseTagsService;
use Prospecter\Core\Prospecting\Application\Port\TaggedOrganizations;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer, in the scenarios (ADR 0045, 0089, 0217). Campaigns says which organizations carry
 * every chosen tag.
 */
final readonly class CampaignsTaggedOrganizations implements TaggedOrganizations
{
    public function __construct(private WhichOrganizationsCarryTheseTagsService $whichOrganizationsCarryTheseTagsService)
    {
    }

    public function carrying(AccountId $accountId, array $tags): array
    {
        $kept = new KeptOrganizationsCarryingTags();
        ($this->whichOrganizationsCarryTheseTagsService)(new WhichOrganizationsCarryTheseTags($accountId->value, $tags), $kept);

        return array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $kept->organizationIds);
    }
}
