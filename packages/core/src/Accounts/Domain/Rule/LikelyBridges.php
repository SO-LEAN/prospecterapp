<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;

final class LikelyBridges
{
    private const array BRIDGE_DISTANCE_BY_ISO_WEEKDAY = [2 => -1, 4 => 1];

    /**
     * @return array<string, PublicHoliday> each bridge's day ("2026-05-15") with the holiday it joins to the weekend
     */
    #[\NoDiscard]
    public static function in(int $year, HolidayCalendar $calendar): array
    {
        $holidays = [...PublicHolidays::in($year, $calendar), ...PublicHolidays::in($year + 1, $calendar)];
        $bridges = [];
        foreach ($holidays as $day => $holiday) {
            $bridge = self::bridgeOf(new \DateTimeImmutable($day));
            if (null !== $bridge) {
                $bridges[$bridge] = $holiday;
            }
        }

        return array_filter(array_diff_key($bridges, $holidays), static fn (string $day): bool => str_starts_with($day, $year.'-'), ARRAY_FILTER_USE_KEY);
    }

    private static function bridgeOf(\DateTimeImmutable $holiday): ?string
    {
        $distance = self::BRIDGE_DISTANCE_BY_ISO_WEEKDAY[(int) $holiday->format('N')] ?? null;

        return null === $distance ? null : $holiday->modify(sprintf('%+d day', $distance))->format('Y-m-d');
    }
}
