<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Rule;

use Prospecter\Core\Connectors\Domain\Model\ConnectionState;

/**
 * A connection is live while its provider still grants the access it gave: it reached its calendar at its last push. A
 * connection to reconnect reaches nothing. Both the connection and WhichHaveAConnectedCalendar's read model ask this
 * rule (ADR 0088).
 */
final readonly class LiveConnection
{
    #[\NoDiscard]
    public static function is(ConnectionState $state): bool
    {
        return ConnectionState::Connected === $state;
    }
}
