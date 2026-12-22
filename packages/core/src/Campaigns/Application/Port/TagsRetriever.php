<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface TagsRetriever
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationTagSources> one per organization, in the given order
     */
    public function sourcesOfOrganizations(AccountId $accountId, array $organizations): array;

    /** From every tag its organizations and contacts carry, and from where its prospected organizations are. */
    public function suggestedIn(AccountId $accountId): SuggestedTags;
}
