<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

/**
 * What my account's region makes of a period's days: its public holidays, and the likely bridges between one of
 * them and a weekend. `holidayCalendar` names the region's public holidays: national, or alsaceMoselle. It also gives
 * every zone's school holidays that overlap the period.
 */
final readonly class MySalesCalendar
{
    /**
     * @param list<HolidayInCalendar>        $publicHolidays the period's public holidays, a weekend one included, by day
     * @param list<LikelyBridge>             $likelyBridges  the period's likely bridges, by day
     * @param list<SchoolHolidaysInCalendar> $schoolHolidays every zone's school holidays that overlap the period
     */
    public function __construct(
        public string $holidayCalendar,
        public array $publicHolidays,
        public array $likelyBridges,
        public array $schoolHolidays,
    ) {
    }
}
