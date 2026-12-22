<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface TaggedOrganizationsRetriever
{
    /**
     * @return list<OrganizationTagSources> one per organization whose fact says it is prospected, in no particular order
     */
    public function sourcesOfEveryOrganization(AccountId $accountId): array;
}
