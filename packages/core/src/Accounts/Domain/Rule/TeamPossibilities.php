<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Model\TeamIntent;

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

    /** @return list<TeamIntent> */
    #[\NoDiscard]
    public static function onMyselfGiven(Role ...$roles): array
    {
        return AdministrationRight::isGrantedBy(...$roles) ? [TeamIntent::ChangeAMembersRoles] : [];
    }

    /** @return list<TeamIntent> */
    #[\NoDiscard]
    public static function onAnotherTeammateGiven(Role ...$roles): array
    {
        return AdministrationRight::isGrantedBy(...$roles) ? [TeamIntent::ChangeAMembersRoles, TeamIntent::RemoveAMember] : [];
    }

    /** @return list<TeamIntent> */
    #[\NoDiscard]
    public static function onASecondFactorTurnedOnGiven(Role ...$roles): array
    {
        return AdministrationRight::isGrantedBy(...$roles) ? [TeamIntent::ResetASecondFactor] : [];
    }
}
