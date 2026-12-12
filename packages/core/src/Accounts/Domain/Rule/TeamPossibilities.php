<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Model\TeamIntent;

/**
 * What a member may do on their account's team. Only an administrator registers a member, as `Member::registerBy()`
 * decides. Any other member may only see the team.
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
}
