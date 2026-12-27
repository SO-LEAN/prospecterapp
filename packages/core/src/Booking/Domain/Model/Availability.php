<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

final readonly class Availability
{
    /**
     * @param list<InactivePeriod> $inactivePeriods
     * @param list<string>         $publicHolidays  YYYY-MM-DD
     */
    public function __construct(
        public WeeklyWindows $windows,
        public HostTimeZone $timeZone,
        public array $inactivePeriods,
        public SlotDuration $slotDuration,
        public array $publicHolidays,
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
