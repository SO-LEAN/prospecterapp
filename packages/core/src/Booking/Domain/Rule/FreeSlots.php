<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Rule;

use Prospecter\Core\Booking\Domain\Model\Availability;
use Prospecter\Core\Booking\Domain\Model\BookableDay;
use Prospecter\Core\Booking\Domain\Model\BusyPeriod;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\Booking\Domain\Model\Weekday;
use Prospecter\Core\Booking\Domain\Model\Window;

/**
 * The slots a booker can choose (ADR 0153, 0253). The host's windows are cut into slots of the chosen duration from
 * their start, for 14 days from tomorrow on the host's clock. No slot falls on an inactive period's day or overlaps a
 * time when the host is already busy.
 */
final readonly class FreeSlots
{
    private const int HORIZON_DAYS = 14;

    /**
     * @param list<BusyPeriod> $busyPeriods
     *
     * @return list<BookableDay> the 14 days from tomorrow, each with its free slots, the soonest first
     */
    #[\NoDiscard]
    public static function given(Availability $availability, array $busyPeriods, \DateTimeImmutable $at): array
    {
        $today = $at->setTimezone(new \DateTimeZone($availability->timeZone->name))->setTime(0, 0);

        return array_map(static fn (int $ahead): BookableDay => self::dayOf($availability, $busyPeriods, $today->modify(sprintf('+%d days', $ahead))), range(1, self::HORIZON_DAYS));
    }

    /**
     * @param list<BusyPeriod> $busyPeriods
     */
    private static function dayOf(Availability $availability, array $busyPeriods, \DateTimeImmutable $day): BookableDay
    {
        $window = array_find($availability->windows->windows, static fn (Window $window): bool => $window->weekday === Weekday::from(strtolower($day->format('l'))));
        $inactive = $availability->isInactiveOn($day->format('Y-m-d'));

        return new BookableDay($day->format('Y-m-d'), null === $window || $inactive ? [] : self::freeSlotsOf($window, $availability->slotDuration, $busyPeriods, $day));
    }

    /**
     * @param list<BusyPeriod> $busyPeriods
     *
     * @return list<\DateTimeImmutable>
     */
    private static function freeSlotsOf(Window $window, SlotDuration $duration, array $busyPeriods, \DateTimeImmutable $day): array
    {
        $isFree = static fn (\DateTimeImmutable $slot): bool => !array_any($busyPeriods, static fn (BusyPeriod $busy): bool => $busy->overlaps($slot, self::endOf($slot, $duration)));

        return array_values(array_filter(self::slotsOf($window, $duration, $day), $isFree));
    }

    private static function endOf(\DateTimeImmutable $slot, SlotDuration $duration): \DateTimeImmutable
    {
        return $slot->modify(sprintf('+%d minutes', $duration->value));
    }

    /**
     * @return list<\DateTimeImmutable>
     */
    private static function slotsOf(Window $window, SlotDuration $duration, \DateTimeImmutable $day): array
    {
        $slots = [];
        for ($minutes = $window->from->minutesOfTheDay; $minutes + $duration->value <= $window->to->minutesOfTheDay; $minutes += $duration->value) {
            $slots[] = $day->setTime(intdiv($minutes, 60), $minutes % 60);
        }

        return $slots;
    }
}
