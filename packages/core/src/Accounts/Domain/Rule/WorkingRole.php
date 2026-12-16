<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\Role;

/**
 * Whether a member works in their account: besides the right to sign in, they prospect, manage personal data or
 * administer the account.
 */
final class WorkingRole
{
    #[\NoDiscard]
    public static function isAmong(Role ...$roles): bool
    {
        return array_any($roles, static fn (Role $role): bool => Role::User !== $role);
    }
}
