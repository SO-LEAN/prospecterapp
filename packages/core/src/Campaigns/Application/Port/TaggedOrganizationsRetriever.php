<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads in one call what each of an account's organizations derives its tags from, to search the organizations by
 * tags (ADR 0088, 0142, 0143).
 */
interface TaggedOrganizationsRetriever
{
    /**
     * @return list<OrganizationTagSources> one per organization whose fact says it is prospected, in no particular order
     */
    public function sourcesOfEveryOrganization(AccountId $accountId): array;
}
