<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * A member who already had a connection connected their account at a provider again: the same account, or another
 * one that replaces it.
 */
final readonly class Reconnected extends ConnectionEvent
{
}
