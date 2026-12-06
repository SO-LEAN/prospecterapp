<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\Booking\Domain\Exception\OverlappingWindows;

/**
 * The host's weekly windows, Monday first, each day's in the order of their hours. A day's windows do not overlap.
 */
final readonly class WeeklyWindows
{
    /**
     * @var list<Window>
     */
    public array $windows;

    public function __construct(Window ...$windows)
    {
        usort($windows, static fn (Window $one, Window $other): int => self::placeOf($one) <=> self::placeOf($other));
        $overlapping = array_find(array_keys($windows), static fn (int $index): bool => $index > 0 && $windows[$index - 1]->overlaps($windows[$index]));
        if (null !== $overlapping) {
            throw OverlappingWindows::on($windows[$overlapping]->weekday);
        }
        $this->windows = $windows;
    }

    public function eachHoldsASlotOf(SlotDuration $duration): bool
    {
        return array_all($this->windows, static fn (Window $window): bool => $window->holdsASlotOf($duration));
    }

    /**
     * @return array{int|string|false, int}
     */
    private static function placeOf(Window $window): array
    {
        return [array_search($window->weekday, Weekday::cases(), true), $window->from->minutesOfTheDay];
    }
}
