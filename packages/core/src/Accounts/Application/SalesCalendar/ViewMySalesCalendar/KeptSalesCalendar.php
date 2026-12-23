<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ViewMySalesCalendar;

use Prospecter\Core\Accounts\Application\SalesCalendar\MySalesCalendar;

final class KeptSalesCalendar implements ViewMySalesCalendarOutput
{
    public private(set) MySalesCalendar $calendar;

    public function present(MySalesCalendar $calendar): void
    {
        $this->calendar = $calendar;
    }
}
