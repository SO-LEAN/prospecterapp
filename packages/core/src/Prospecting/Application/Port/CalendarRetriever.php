<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\Calendar;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

interface CalendarRetriever
{
    /**
     * The exchanges come by their date, then by their id. The to-dos' days are read on the reader's clock, and the
     * to-dos come by their due as written (ADR 0134).
     */
    public function of(Prospector $holder, CalendarPeriod $period): Calendar;
}
