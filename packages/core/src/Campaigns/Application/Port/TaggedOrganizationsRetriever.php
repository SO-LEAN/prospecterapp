<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads at once what the tags of every organization in an account are derived from, to search the organizations by
 * tags (ADR 0088, 0142, 0143).
 */
interface TaggedOrganizationsRetriever
{
    /**
     * @return list<OrganizationTagSources> one per organization whose fact says it is prospected, in no particular order
     */
    public function sourcesOfEveryOrganization(AccountId $accountId): array;
}
