<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Rule;

use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;

/**
 * A year's public holidays in an account's region. Easter comes from Meeus's algorithm, so no table needs updating.
 */
final class PublicHolidays
{
    private const array ON_A_FIXED_DATE = [
        '01-01' => PublicHoliday::NewYearsDay,
        '05-01' => PublicHoliday::LabourDay,
        '05-08' => PublicHoliday::VictoryInEurope,
        '07-14' => PublicHoliday::BastilleDay,
        '08-15' => PublicHoliday::Assumption,
        '11-01' => PublicHoliday::AllSaints,
        '11-11' => PublicHoliday::Armistice,
        '12-25' => PublicHoliday::Christmas,
        '12-26' => PublicHoliday::SaintStephensDay,
    ];

    /** The movable feasts, keyed by their distance in days from Easter Sunday. */
    private const array AFTER_EASTER = [
        -2 => PublicHoliday::GoodFriday,
        1 => PublicHoliday::EasterMonday,
        39 => PublicHoliday::Ascension,
        50 => PublicHoliday::WhitMonday,
    ];

    /**
     * @return array<string, PublicHoliday> each holiday by its day ("2026-12-25"), in the order of the days
     */
    #[\NoDiscard]
    public static function in(int $year, HolidayCalendar $calendar): array
    {
        $holidays = array_filter([...self::onAFixedDate($year), ...self::afterEaster($year)], $calendar->observes(...));
        ksort($holidays);

        return $holidays;
    }

    /**
     * @return array<string, PublicHoliday>
     */
    private static function onAFixedDate(int $year): array
    {
        $holidays = [];
        foreach (self::ON_A_FIXED_DATE as $monthAndDate => $holiday) {
            $holidays[sprintf('%d-%s', $year, $monthAndDate)] = $holiday;
        }

        return $holidays;
    }

    /**
     * @return array<string, PublicHoliday>
     */
    private static function afterEaster(int $year): array
    {
        $easter = self::easterSundayOf($year);
        $holidays = [];
        foreach (self::AFTER_EASTER as $days => $holiday) {
            $holidays[$easter->modify(sprintf('%+d days', $days))->format('Y-m-d')] = $holiday;
        }

        return $holidays;
    }

    /**
     * Easter Sunday of a Gregorian year, by Meeus's algorithm (Astronomical Algorithms, chapter 8).
     */
    private static function easterSundayOf(int $year): \DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $date = ($h + $l - 7 * $m + 114) % 31 + 1;

        return new \DateTimeImmutable(sprintf('%d-%02d-%02d', $year, $month, $date));
    }
}
