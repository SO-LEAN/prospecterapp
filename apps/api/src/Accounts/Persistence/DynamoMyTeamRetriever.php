<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Application\Port\MyTeamRetriever;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Port\SecondFactors;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads my account's members in the `MEMBER#<id>` / `MEMBER` items that `DynamoMemberRepository` writes. `GSI1` lists
 * them in their account (`MEMBERS#<account>`) by their ids, which are ordered by time. It does not restore the members
 * (ADR 0088). Authentication tells whether each member turned a second factor on.
 */
final readonly class DynamoMyTeamRetriever implements MyTeamRetriever
{
    public function __construct(#[Target] private Table $accountsTable, private SecondFactors $secondFactors)
    {
    }

    public function of(MemberId $me): MyTeam
    {
        $member = Typed::document(($this->accountsTable->item(AccountsKeys::member($me->value), AccountsKeys::MEMBER) ?? throw UnknownMember::identifiedBy($me))['member']);
        $items = $this->accountsTable->query(AccountsKeys::membersOf(Typed::string($member['accountId'])), Table::BY_GSI1);

        return new MyTeam(array_map($this->teammateOf(...), array_reverse($items)));
    }

    /**
     * @param array<string, mixed> $item
     */
    private function teammateOf(array $item): Teammate
    {
        $member = Typed::document($item['member']);

        $id = Typed::string($member['id']);

        return new Teammate($id, Typed::string($member['personId']), Typed::strings($member['roles']), $this->secondFactors->isOn(new MemberId($id)));
    }
}
