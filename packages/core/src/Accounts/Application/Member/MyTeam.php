<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Model\TeamIntent;
use Prospecter\Core\Accounts\Domain\Rule\TeamPossibilities;

/**
 * My team: the members of my account, in the order they were registered. It asks `TeamPossibilities` what its reader
 * may do on it, given the reader's roles.
 */
final readonly class MyTeam
{
    /**
     * @param list<Teammate> $members
     */
    public function __construct(public array $members)
    {
    }

    /**
     * @return list<string> the names of what the reader may do on their team: RegisterAMember
     */
    public function teamIntentsOf(string $reader): array
    {
        return self::namesOf(TeamPossibilities::given(...$this->rolesOf($reader)));
    }

    /**
     * @return list<string> the names of what the reader may do on the member: ChangeAMembersRoles...
     */
    public function intentsOn(Teammate $member, string $reader): array
    {
        $roles = $this->rolesOf($reader);

        return self::namesOf($reader === $member->memberId ? TeamPossibilities::onMyselfGiven(...$roles) : self::onAnother($member, $roles));
    }

    /**
     * @param list<Role> $roles the reader's
     *
     * @return list<TeamIntent>
     */
    private static function onAnother(Teammate $member, array $roles): array
    {
        $intents = TeamPossibilities::onAnotherTeammateGiven(...$roles);

        return $member->secondFactorIsOn ? [...$intents, ...TeamPossibilities::onASecondFactorTurnedOnGiven(...$roles)] : $intents;
    }

    /**
     * @return list<Role>
     */
    private function rolesOf(string $reader): array
    {
        $me = array_find($this->members, static fn (Teammate $member): bool => $reader === $member->memberId);

        return array_map(Role::from(...), $me->roles ?? []);
    }

    /**
     * @param list<TeamIntent> $intents
     *
     * @return list<string>
     */
    private static function namesOf(array $intents): array
    {
        return array_map(static fn (TeamIntent $intent): string => $intent->name, $intents);
    }
}
