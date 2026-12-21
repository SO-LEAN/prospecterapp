<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection;

use Prospecter\Core\Connectors\Domain\Model\ConnectionState;
use Prospecter\Core\Connectors\Domain\Rule\LiveConnection;

/**
 * The state of the connection each member asked has at a provider, in the order asked. A member without a connection
 * is absent.
 */
final readonly class MemberConnectionStates
{
    /**
     * @param list<MemberConnectionState> $members
     */
    public function __construct(public array $members)
    {
    }

    /**
     * @return list<string> the ids of the members whose connection is live (`LiveConnection`), in the order asked
     */
    public function live(): array
    {
        $live = array_filter($this->members, static fn (MemberConnectionState $member): bool => LiveConnection::is(ConnectionState::from($member->state)));

        return array_values(array_map(static fn (MemberConnectionState $member): string => $member->memberId, $live));
    }
}
