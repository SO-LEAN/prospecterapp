<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Model\TeamIntent;

/**
 * What a member may do on their account's team. Only an administrator registers a member, changes a member's roles,
 * resets the second factor another member turned on and removes a member, as `Member::registerBy()`, `Member::changeRolesBy()`,
 * `Member::resetSecondFactorBy()` and `Member::removeBy()` decide. Any other member may only see the team.
 */
final class TeamPossibilities
{
    /**
     * @return list<TeamIntent>
     */
    #[\NoDiscard]
    public static function given(Role ...$roles): array
    {
        return AdministrationRight::isGrantedBy(...$roles) ? [TeamIntent::RegisterAMember] : [];
    }

    /**
     * What the member may do on themselves in their team: an administrator changes their own roles.
     *
     * @return list<TeamIntent>
     */
    #[\NoDiscard]
    public static function onMyselfGiven(Role ...$roles): array
    {
        return AdministrationRight::isGrantedBy(...$roles) ? [TeamIntent::ChangeAMembersRoles] : [];
    }

    /**
     * What the member may do on another member of their team: an administrator changes their roles and removes them.
     *
     * @return list<TeamIntent>
     */
    #[\NoDiscard]
    public static function onAnotherTeammateGiven(Role ...$roles): array
    {
        return AdministrationRight::isGrantedBy(...$roles) ? [TeamIntent::ChangeAMembersRoles, TeamIntent::RemoveAMember] : [];
    }

    /**
     * What the member may do on a teammate's second factor, once the teammate turned it on: an administrator resets it.
     *
     * @return list<TeamIntent>
     */
    #[\NoDiscard]
    public static function onASecondFactorTurnedOnGiven(Role ...$roles): array
    {
        return AdministrationRight::isGrantedBy(...$roles) ? [TeamIntent::ResetASecondFactor] : [];
    }
}
