<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\Calendar;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads a prospector's calendar without restoring the exchanges and the to-dos (ADR 0088). Each exchange reads as the
 * prospector may read it (`ExchangeReading`).
 */
interface CalendarRetriever
{
    /**
     * Returns the exchanges the prospector holds that happen in the period, whatever their status, and who they are
     * with. The prospector planned or logged each of them. They are sorted by their moment, then by their id. It leaves
     * out an exchange with an organization no longer known. It also returns the to-dos the prospector holds that are
     * due on a day of the period, done or not, read on the reader's clock and sorted by their due as written (ADR 0134).
     */
    public function of(Prospector $holder, CalendarPeriod $period): Calendar;
}
