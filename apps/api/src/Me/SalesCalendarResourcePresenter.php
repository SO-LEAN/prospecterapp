<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\LikelyBridgeResource;
use App\Me\Resource\PublicHolidayResource;
use App\Me\Resource\SalesCalendarLinksResource;
use App\Me\Resource\SalesCalendarResource;
use App\Me\Resource\SchoolHolidaysResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar\ConsultMySalesCalendarOutput;
use Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar\HolidayInCalendar;
use Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar\LikelyBridge;
use Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar\MySalesCalendar;
use Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar\SchoolHolidaysInCalendar;

/**
 * Presents my sales calendar as the API shows it. Each call builds its own presenter (ADR 0085).
 */
final class SalesCalendarResourcePresenter implements ConsultMySalesCalendarOutput
{
    public private(set) SalesCalendarResource $resource;

    public function __construct(private readonly Links $links, private readonly int $year, private readonly ?int $month)
    {
    }

    public function present(MySalesCalendar $calendar): void
    {
        $this->resource = new SalesCalendarResource(
            $calendar->holidayCalendar,
            array_map(static fn (HolidayInCalendar $holiday): PublicHolidayResource => new PublicHolidayResource($holiday->day, $holiday->holiday, $holiday->regional), $calendar->publicHolidays),
            array_map(static fn (LikelyBridge $bridge): LikelyBridgeResource => new LikelyBridgeResource($bridge->day, $bridge->holiday), $calendar->likelyBridges),
            array_map(static fn (SchoolHolidaysInCalendar $holidays): SchoolHolidaysResource => new SchoolHolidaysResource($holidays->holidays, strtoupper($holidays->zone), $holidays->from, $holidays->until), $calendar->schoolHolidays),
            new SalesCalendarLinksResource($this->links->to('api_me_sales_calendar', $this->period())),
        );
    }

    /**
     * @return array<string, string>
     */
    private function period(): array
    {
        return ['year' => (string) $this->year] + (null === $this->month ? [] : ['month' => (string) $this->month]);
    }
}
