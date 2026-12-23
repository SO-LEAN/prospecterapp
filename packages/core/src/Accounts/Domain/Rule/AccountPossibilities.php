<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\AccountIntent;

final class AccountPossibilities
{
    /**
     * @return list<AccountIntent>
     */
    #[\NoDiscard]
    public static function given(bool $isAMember, bool $isAnAdministrator, bool $hasLogo): array
    {
        if (!$isAMember) {
            return [];
        }

        return array_values(array_filter(AccountIntent::cases(), static fn (AccountIntent $intent): bool => match ($intent) {
            AccountIntent::ChangeLogo, AccountIntent::RequireTwoFactor, AccountIntent::StopRequiringTwoFactor => $isAnAdministrator,
            AccountIntent::RemoveLogo => $isAnAdministrator && $hasLogo,
            default => true,
        }));
    }
}
