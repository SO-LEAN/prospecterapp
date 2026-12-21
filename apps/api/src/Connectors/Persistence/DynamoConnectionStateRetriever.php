<?php

declare(strict_types=1);

namespace App\Connectors\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Connectors\Application\Connection\MemberConnectionState;
use Prospecter\Core\Connectors\Application\Connection\MemberConnectionStates;
use Prospecter\Core\Connectors\Application\Port\ConnectionStateRetriever;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the members' connections at a provider, in one batch, from the items that `DynamoConnectionRepository` writes.
 * It does not restore them (ADR 0088), and it leaves their tokens unread.
 */
final readonly class DynamoConnectionStateRetriever implements ConnectionStateRetriever
{
    public function __construct(#[Target] private Table $connectorsTable)
    {
    }

    /**
     * @param list<MemberId> $members
     */
    public function ofMembers(array $members, Provider $provider): MemberConnectionStates
    {
        $items = $this->connectorsTable->itemsInTheOrderOf(array_map(static fn (MemberId $member): string => ConnectorsKeys::member($member->value), $members), ConnectorsKeys::connection($provider->value));

        return new MemberConnectionStates(array_map(
            static fn (array $connection): MemberConnectionState => new MemberConnectionState(Typed::string($connection['member']), Typed::string($connection['state'])),
            Typed::documents(array_column($items, 'connection')),
        ));
    }
}
