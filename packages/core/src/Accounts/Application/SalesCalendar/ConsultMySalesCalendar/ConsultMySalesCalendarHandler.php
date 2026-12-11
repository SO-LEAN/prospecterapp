<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Model\PublicHoliday;
use Prospecter\Core\Accounts\Domain\Model\SalesPeriod;
use Prospecter\Core\Accounts\Domain\Rule\LikelyBridges;
use Prospecter\Core\Accounts\Domain\Rule\PublicHolidays;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * My account's public holidays and likely bridges over a period. The account's postal code says which public
 * holidays apply.
 */
final readonly class ConsultMySalesCalendarHandler implements QueryHandler
{
    public function __construct(private MyAccountRetriever $myAccountRetriever)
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
        ));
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
