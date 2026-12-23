<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

use Prospecter\Core\Prospecting\Domain\Rule\AccountOrganizations;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class OrganizationAccounts
{
    /**
     * @param list<OrganizationAccount> $organizations
     */
    public function __construct(public array $organizations)
    {
    }

    /**
     * @return list<string> organization ids
     */
    #[\NoDiscard]
    public function prospectedBy(AccountId $account): array
    {
        return array_values(array_map(static fn (OrganizationAccount $organization): string => $organization->organizationId, $this->of($account)));
    }

    /**
     * @return array<string, string|null> emails by organization id
     */
    #[\NoDiscard]
    public function emailsProspectedBy(AccountId $account): array
    {
        return array_column(array_map(static fn (OrganizationAccount $organization): array => [$organization->organizationId, $organization->email], $this->of($account)), 1, 0);
    }

    /**
     * @return array<int, OrganizationAccount>
     */
    private function of(AccountId $account): array
    {
        return array_filter($this->organizations, static fn (OrganizationAccount $organization): bool => AccountOrganizations::include($account, new AccountId($organization->accountId)));
    }
}
