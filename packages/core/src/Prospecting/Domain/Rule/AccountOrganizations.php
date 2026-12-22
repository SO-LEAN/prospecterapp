<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An account's organizations are those it prospects: another account never reads them. `Organization` and the
 * `OrganizationAccounts` read model both ask this rule (ADR 0088).
 */
final readonly class AccountOrganizations
{
    #[\NoDiscard]
    public static function include(AccountId $account, AccountId $organizationAccount): bool
    {
        return $organizationAccount->equals($account);
    }
}
