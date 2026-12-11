<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;

/**
 * The working days that many people take off to join a public holiday to a weekend: the Friday after a holiday on a
 * Thursday, and the Monday before a holiday on a Tuesday. A day that is itself a public holiday is no bridge. The next
 * year's New Year's Day on a Tuesday makes a bridge of the year's last day.
 */
final class LikelyBridges
{
    /** The days between a holiday and its bridge, by the holiday's ISO weekday: Tuesday, Thursday. */
    private const array BRIDGE_AFTER = [2 => -1, 4 => 1];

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
        $distance = self::BRIDGE_AFTER[(int) $holiday->format('N')] ?? null;

        return null === $distance ? null : $holiday->modify(sprintf('%+d day', $distance))->format('Y-m-d');
    }
}
