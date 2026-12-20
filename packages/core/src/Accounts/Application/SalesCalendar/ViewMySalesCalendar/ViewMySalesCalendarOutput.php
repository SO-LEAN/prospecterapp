<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ViewMySalesCalendar;

use Prospecter\Core\Accounts\Application\SalesCalendar\MySalesCalendar;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMySalesCalendarOutput extends OutputPort
{
    public function present(MySalesCalendar $calendar): void;
}
