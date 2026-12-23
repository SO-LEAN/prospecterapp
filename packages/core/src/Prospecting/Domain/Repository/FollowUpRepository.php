<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Repository;

use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface FollowUpRepository
{
    public function save(FollowUp $followUp): void;

    public function remove(AccountId $accountId, OrganizationId $organization): void;

    /**
     * @param list<OrganizationId> $organizations
     *
     * @return list<FollowUp> in no order
     */
    public function ofOrganizations(AccountId $accountId, array $organizations): array;

    /**
     * @return list<FollowUp> in no order
     */
    public function ofAccount(AccountId $accountId): array;
}
