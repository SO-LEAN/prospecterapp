<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Repository;

use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The follow-up of each organization an account prospects, a projection that can be recomputed.
 */
interface FollowUpRepository
{
    public function save(FollowUp $followUp): void;

    public function remove(AccountId $accountId, OrganizationId $organization): void;

    /**
     * Returns the follow-ups of those of the account's organizations that have one, in no particular order.
     *
     * @param list<OrganizationId> $organizations
     *
     * @return list<FollowUp>
     */
    public function ofOrganizations(AccountId $accountId, array $organizations): array;

    /**
     * Returns all the account's follow-ups, in no particular order.
     *
     * @return list<FollowUp>
     */
    public function ofAccount(AccountId $accountId): array;
}
