<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Rule;

use Prospecter\Core\Connectors\Domain\Model\ConnectionState;

final readonly class LiveConnection
{
    #[\NoDiscard]
    public static function is(ConnectionState $state): bool
    {
        return ConnectionState::Connected === $state;
    }
}
