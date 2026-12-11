<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

/**
 * What my account's region makes of a period's days: its public holidays, and the likely bridges between one of
 * them and a weekend. `holidayCalendar` names the region's public holidays: national, or alsaceMoselle.
 */
final readonly class MySalesCalendar
{
    /**
     * @param list<HolidayInCalendar> $publicHolidays the period's public holidays, a weekend one included, by day
     * @param list<LikelyBridge>      $likelyBridges  the period's likely bridges, by day
     */
    public function __construct(
        public string $holidayCalendar,
        public array $publicHolidays,
        public array $likelyBridges,
    ) {
    }
}
