<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;
use Prospecter\Core\Accounts\Domain\Model\SalesPeriod;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Rule\LikelyBridges;
use Prospecter\Core\Accounts\Domain\Rule\PublicHolidays;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * My account's public holidays and likely bridges over a period. The account's postal code says which public
 * holidays apply. Every zone's school holidays that overlap the period come from the last synchronization.
 */
final readonly class ConsultMySalesCalendarHandler implements QueryHandler
{
    public function __construct(private MyAccountRetriever $myAccountRetriever, private SynchronizedSchoolHolidays $synchronizedSchoolHolidays)
    {
    }

    public function __invoke(ConsultMySalesCalendar $query, ConsultMySalesCalendarOutput $output): void
    {
        $calendar = HolidayCalendar::ofPostalCode($this->myAccountRetriever->of(new MemberId($query->memberId))->organizationPostalCode);
        $period = new SalesPeriod($query->year, $query->month);

        $output->present(new MySalesCalendar(
            $calendar->value,
            self::inPeriod($period, PublicHolidays::in($query->year, $calendar), static fn (string $day, PublicHoliday $holiday): HolidayInCalendar => new HolidayInCalendar($day, $holiday->value, $holiday->isRegional())),
            self::inPeriod($period, LikelyBridges::in($query->year, $calendar), static fn (string $day, PublicHoliday $holiday): LikelyBridge => new LikelyBridge($day, $holiday->value)),
            $this->schoolHolidaysDuring($period),
        ));
    }

    /**
     * @return list<SchoolHolidaysInCalendar>
     */
    private function schoolHolidaysDuring(SalesPeriod $period): array
    {
        $overlapping = array_filter($this->synchronizedSchoolHolidays->all(), static fn (SchoolHoliday $holiday): bool => $period->overlaps($holiday->from, $holiday->until));

        return array_values(array_map(static fn (SchoolHoliday $holiday): SchoolHolidaysInCalendar => new SchoolHolidaysInCalendar($holiday->break->value, $holiday->zone->value, $holiday->from, $holiday->until), $overlapping));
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
