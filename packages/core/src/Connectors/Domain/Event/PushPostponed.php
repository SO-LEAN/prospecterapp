<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * A push reached nothing because the connection is to reconnect. The calendar may miss what changed.
 */
final readonly class PushPostponed extends CalendarEntryEvent
{
}
