<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewCalendar;

use Prospecter\Core\Prospecting\Application\Agenda\Calendar;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewCalendarOutput extends OutputPort
{
    public function present(Calendar $calendar): void;
}
