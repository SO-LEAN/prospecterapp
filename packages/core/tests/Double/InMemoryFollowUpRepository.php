<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class InMemoryFollowUpRepository implements FollowUpRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function save(FollowUp $followUp): void
    {
        $this->database->storeFollowUp($followUp);
    }

    public function remove(AccountId $accountId, OrganizationId $organization): void
    {
        $this->database->forgetFollowUp($accountId, $organization);
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    public function ofOrganizations(AccountId $accountId, array $organizations): array
    {
        return array_values(array_filter(array_map(fn (OrganizationId $organization): ?FollowUp => $this->database->followUp($accountId, $organization), $organizations)));
    }

    public function ofAccount(AccountId $accountId): array
    {
        return $this->database->followUpsOf($accountId);
    }
}
