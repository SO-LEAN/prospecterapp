<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar;

use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;
use Prospecter\Core\Accounts\Domain\Model\SalesPeriod;
use Prospecter\Core\Accounts\Domain\Rule\LikelyBridges;
use Prospecter\Core\Accounts\Domain\Rule\PublicHolidays;

/**
 * What my account's region makes of a period's days: its public holidays, and the likely bridges between one of
 * them and a weekend. The account's postal code says which public holidays apply. The school holidays come from the
 * last synchronization. A period is a year, or one of its months.
 */
final readonly class MySalesCalendar
{
    /**
     * @param list<SchoolHolidaysInCalendar> $schoolHolidays every zone's school holidays, as last synchronized
     */
    public function __construct(
        public ?string $postalCode,
        public array $schoolHolidays,
    ) {
    }

    /**
     * The name of the region's public holidays: national, or alsaceMoselle.
     */
    public function holidayCalendar(): string
    {
        return $this->calendar()->value;
    }

    /**
     * @return list<HolidayInCalendar> the period's public holidays, a weekend one included, by day
     */
    public function publicHolidaysIn(int $year, ?int $month = null): array
    {
        return self::inPeriod(new SalesPeriod($year, $month), PublicHolidays::in($year, $this->calendar()), static fn (string $day, PublicHoliday $holiday): HolidayInCalendar => new HolidayInCalendar($day, $holiday->value, $holiday->isRegional()));
    }

    /**
     * @return list<string> the year's public holidays' days
     */
    public function publicHolidayDaysIn(int $year): array
    {
        return array_map(static fn (HolidayInCalendar $holiday): string => $holiday->day, $this->publicHolidaysIn($year));
    }

    /**
     * @return list<LikelyBridge> the period's likely bridges, by day
     */
    public function likelyBridgesIn(int $year, ?int $month = null): array
    {
        return self::inPeriod(new SalesPeriod($year, $month), LikelyBridges::in($year, $this->calendar()), static fn (string $day, PublicHoliday $holiday): LikelyBridge => new LikelyBridge($day, $holiday->value));
    }

    /**
     * @return list<SchoolHolidaysInCalendar> every zone's school holidays that overlap the period
     */
    public function schoolHolidaysDuring(int $year, ?int $month = null): array
    {
        $period = new SalesPeriod($year, $month);

        return array_values(array_filter($this->schoolHolidays, static fn (SchoolHolidaysInCalendar $holidays): bool => $period->overlaps($holidays->from, $holidays->until)));
    }

    private function calendar(): HolidayCalendar
    {
        return HolidayCalendar::ofPostalCode($this->postalCode);
    }

    /**
     * @template T
     *
     * @param array<string, PublicHoliday>       $days
     * @param \Closure(string, PublicHoliday): T $answer
     *
     * @return list<T>
     */
    private static function inPeriod(SalesPeriod $period, array $days, \Closure $answer): array
    {
        $held = array_filter($days, $period->holds(...), ARRAY_FILTER_USE_KEY);

        return array_map($answer, array_keys($held), $held);
    }
}
