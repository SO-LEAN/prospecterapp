<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Connectors\Application\Connection\MemberConnectionState;
use Prospecter\Core\Connectors\Application\Connection\MemberConnectionStates;
use Prospecter\Core\Connectors\Application\Port\ConnectionStateRetriever;
use Prospecter\Core\Connectors\Domain\Model\Connection;
use Prospecter\Core\Connectors\Domain\Model\ConnectionState;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the state of the connections that the in-memory repository saved, as the adapter reads their items. Google is
 * the only provider, so a member's connections are those at the provider asked.
 */
final readonly class InMemoryConnectionStateRetriever implements ConnectionStateRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<MemberId> $members
     */
    public function ofMembers(array $members, Provider $provider): MemberConnectionStates
    {
        $connections = array_merge(...array_map(fn (MemberId $member): array => $this->database->connectionsOf($member->value), $members));

        return new MemberConnectionStates(array_map(self::stateOf(...), $connections));
    }

    private static function stateOf(Connection $connection): MemberConnectionState
    {
        return new MemberConnectionState($connection->member()->value, StateOf::the($connection)->object('state', ConnectionState::class)->value);
    }
}
