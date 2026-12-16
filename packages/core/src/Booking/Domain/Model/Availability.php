<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

/**
 * When a host is bookable: their weekly windows on their clock, except on the days of their inactive periods and on
 * their account's public holidays, and how long each slot lasts.
 */
final readonly class Availability
{
    /**
     * @param list<InactivePeriod> $inactivePeriods
     * @param list<string>         $publicHolidays  their account's public holidays, YYYY-MM-DD
     */
    public function __construct(
        public WeeklyWindows $windows,
        public HostTimeZone $timeZone,
        public array $inactivePeriods,
        public SlotDuration $slotDuration,
        public array $publicHolidays = [],
    ) {
    }

    /**
     * @param string $day YYYY-MM-DD, on the host's clock
     */
    public function isOffOn(string $day): bool
    {
        return in_array($day, $this->publicHolidays, true) || array_any($this->inactivePeriods, static fn (InactivePeriod $period): bool => $period->covers($day));
    }
}
