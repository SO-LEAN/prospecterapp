<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\Booking\Domain\Exception\WindowOffTheQuarterHour;
use Prospecter\Core\Booking\Domain\Exception\WindowTooShort;

/**
 * When the host is bookable on a weekday: from one time to a later one. Both times fall on a quarter hour. The window
 * holds at least one slot of the shortest duration. Its page checks that it holds one of the page's duration.
 */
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

    public function holdsASlotOf(SlotDuration $duration): bool
    {
        return $this->from->minutesUntil($this->to) >= $duration->value;
    }
}
