<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Application\Port\MyTeamRetriever;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the members that the in-memory repository saved, as the adapter reads an account's members in the table: by
 * their ids, which are ordered by time. Authentication tells whether each one turned a second factor on.
 */
final readonly class InMemoryMyTeamRetriever implements MyTeamRetriever
{
    public function __construct(private InMemoryDatabase $database, private InMemorySecondFactors $secondFactors)
    {
    }

    public function of(MemberId $me): MyTeam
    {
        $member = $this->database->member($me->value) ?? throw UnknownMember::identifiedBy($me);

        return new MyTeam(array_map($this->teammateOf(...), $this->database->membersOf($member->accountId()->value)));
    }

    private function teammateOf(Member $member): Teammate
    {
        $state = StateOf::the($member);

        return new Teammate(
            $member->id()->value,
            $state->object('personId', ProfileId::class)->value,
            array_map(static fn (Role $role): string => $role->value, $state->listOf('roles', Role::class)),
            $this->secondFactors->isOn($member->id()),
        );
    }
}
