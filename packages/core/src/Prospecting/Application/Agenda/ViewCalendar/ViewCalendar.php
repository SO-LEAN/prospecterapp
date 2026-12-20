<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewCalendar;

/**
 * Reads the prospector's calendar over a period of six weeks at most. The period runs from the start of its first
 * day until the start of the day after its last day. The query carries the time of reading, on the reader's clock. Its
 * client asks the calendar at that time what each exchange offers, what is late and the month it sums up.
 */
final readonly class ViewCalendar
{
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public \DateTimeImmutable $at,
    ) {
    }
}
