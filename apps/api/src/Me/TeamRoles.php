<?php

declare(strict_types=1);

namespace App\Me;

/**
 * The roles a member works with, by their names in the API. Every member signs in, so `ROLE_USER` says nothing.
 */
final class TeamRoles
{
    public const array NAMES = ['prospector', 'personalData', 'administrator'];

    private const array CORE_ROLES = [
        'prospector' => 'ROLE_PROSPECTOR',
        'personalData' => 'ROLE_PERSONAL_DATA',
        'administrator' => 'ROLE_ADMIN',
    ];

    public static function coreRoleOf(string $name): string
    {
        return self::CORE_ROLES[$name];
    }

    /**
     * @param list<string> $coreRoles
     *
     * @return list<string> the names of the roles a member works with, in the core's order
     */
    public static function namesOf(array $coreRoles): array
    {
        return array_values(array_filter(array_map(static fn (string $role): string|false => array_search($role, self::CORE_ROLES, true), $coreRoles)));
    }
}
