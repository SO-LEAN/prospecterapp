<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ConsultMyTeam;

use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Application\Port\MyTeamRetriever;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Model\TeamIntent;
use Prospecter\Core\Accounts\Domain\Rule\TeamPossibilities;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultMyTeamHandler implements QueryHandler
{
    public function __construct(private MyTeamRetriever $myTeamRetriever)
    {
    }

    public function __invoke(ConsultMyTeam $query, ConsultMyTeamOutput $output): void
    {
        $members = $this->myTeamRetriever->of(new MemberId($query->memberId));
        $me = array_find($members, static fn (Teammate $member): bool => $query->memberId === $member->memberId);
        $myRoles = array_map(Role::from(...), $me->roles ?? []);

        $output->present(new MyTeam(
            array_map(static fn (Teammate $member): Teammate => new Teammate($member->memberId, $member->personId, $member->roles, self::namesOf(self::onTeammate($query->memberId, $member, $myRoles))), $members),
            self::namesOf(TeamPossibilities::given(...$myRoles)),
        ));
    }

    /**
     * @param list<Role> $myRoles
     *
     * @return list<TeamIntent>
     */
    private static function onTeammate(string $me, Teammate $member, array $myRoles): array
    {
        return $me === $member->memberId ? TeamPossibilities::onMyselfGiven(...$myRoles) : TeamPossibilities::onAnotherTeammateGiven(...$myRoles);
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
