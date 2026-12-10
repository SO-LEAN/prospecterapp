<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Port;

use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The opportunities a reaction applies a fact of an organization to (ADR 0243).
 */
interface OpportunitiesOfOrganizationRetriever
{
    /**
     * @return list<string> the ids of the account's opportunities that deal with the organization, open or closed
     */
    public function dealingWith(AccountId $accountId, OrganizationId $organization): array;
}
