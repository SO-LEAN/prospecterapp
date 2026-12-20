<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\AccountIntent;

/**
 * What a member may change in an account (ADR 0088). A member of the account may revise its identity and relocate it.
 * Only an administrator changes its logo, removes it while it has one, and requires its members' second factor or stops
 * requiring it. Anyone else may change nothing. The account refuses any other intent, and the member's view of their
 * account lists these.
 */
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
