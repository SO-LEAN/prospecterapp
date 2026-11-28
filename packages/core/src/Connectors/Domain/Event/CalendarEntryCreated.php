<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * From now on, Connectors follows how an exchange's push into its holder's calendar goes.
 */
final readonly class CalendarEntryCreated extends CalendarEntryEvent
{
}
