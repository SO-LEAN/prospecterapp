<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewCalendar;

use Prospecter\Core\Prospecting\Application\Agenda\Calendar;

final class KeptCalendar implements ViewCalendarOutput
{
    public private(set) Calendar $calendar;

    public function present(Calendar $calendar): void
    {
        $this->calendar = $calendar;
    }
}
