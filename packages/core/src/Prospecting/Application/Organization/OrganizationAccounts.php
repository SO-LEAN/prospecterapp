<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

use Prospecter\Core\Prospecting\Domain\Rule\AccountOrganizations;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The account that prospects each organization asked, with the organization's email. An unknown organization is
 * absent. It asks `AccountOrganizations` which of them an account prospects.
 */
final readonly class OrganizationAccounts
{
    /**
     * @param list<OrganizationAccount> $organizations
     */
    public function __construct(public array $organizations)
    {
    }

    /**
     * @return list<string> the ids of the organizations the account prospects
     */
    #[\NoDiscard]
    public function prospectedBy(AccountId $account): array
    {
        return array_values(array_map(static fn (OrganizationAccount $organization): string => $organization->organizationId, $this->of($account)));
    }

    /**
     * @return array<string, string|null> the email of each organization the account prospects, by the organization's
     *                                    id; none for an organization without an email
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
