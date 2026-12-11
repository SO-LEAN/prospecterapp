<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultMySalesCalendarOutput extends OutputPort
{
    public function present(MySalesCalendar $calendar): void;
}
