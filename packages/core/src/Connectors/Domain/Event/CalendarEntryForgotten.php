<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * The exchange left its holder's calendar, or nothing is left to withdraw it from: Connectors no longer keeps its push.
 */
final readonly class CalendarEntryForgotten extends CalendarEntryEvent
{
}
