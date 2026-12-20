<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the tags put by hand, written with their `#`, without restoring the taggings (ADR 0088). It also reads where
 * the organizations are, as their facts say (ADR 0142).
 */
interface TagsRetriever
{
    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationTagSources> one per organization, in the given order
     */
    public function sourcesOfOrganizations(AccountId $accountId, array $organizations): array;

    /**
     * The tags proposed to the account, from every tag that its organizations and contacts carry and from where each
     * organization it prospects is.
     */
    public function suggestedIn(AccountId $accountId): SuggestedTags;
}
