<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\Booking\Domain\Exception\WindowOffTheQuarterHour;
use Prospecter\Core\Booking\Domain\Exception\WindowTooShort;

final readonly class Window
{
    public function __construct(
        public Weekday $weekday,
        public WallClockTime $from,
        public WallClockTime $to,
    ) {
        if (!$this->holdsASlotOf(SlotDuration::shortest())) {
            throw WindowTooShort::holdsNoSlotOf(SlotDuration::shortest());
        }
        if (!$from->isOnTheQuarterHour() || !$to->isOnTheQuarterHour()) {
            throw WindowOffTheQuarterHour::refused();
        }
    }

    public function overlaps(self $other): bool
    {
        return $this->weekday === $other->weekday
            && $this->from->minutesOfTheDay < $other->to->minutesOfTheDay
            && $other->from->minutesOfTheDay < $this->to->minutesOfTheDay;
    }

    public function holdsASlotOf(SlotDuration $duration): bool
    {
        return $this->from->minutesUntil($this->to) >= $duration->value;
    }
}
