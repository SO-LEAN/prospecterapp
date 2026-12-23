<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class AccountOrganizations
{
    #[\NoDiscard]
    public static function include(AccountId $account, AccountId $organizationAccount): bool
    {
        return $organizationAccount->equals($account);
    }
}
