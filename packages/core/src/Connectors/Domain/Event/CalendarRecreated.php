<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * The provider answered that the former calendar was gone (ADR 0127).
 */
final readonly class CalendarRecreated extends ConnectionEvent
{
}
