<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptSalesCalendar implements ConsultMySalesCalendarOutput
{
    public private(set) MySalesCalendar $calendar;

    public function present(MySalesCalendar $calendar): void
    {
        $this->calendar = $calendar;
    }
}
