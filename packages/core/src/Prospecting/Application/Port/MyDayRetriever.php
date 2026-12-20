<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\MyDay;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads a prospector's day without restoring the exchanges (ADR 0088). Each exchange reads as the prospector may read
 * it (`ExchangeReading`).
 */
interface MyDayRetriever
{
    /**
     * Returns the exchanges the prospector planned in the day, its start included, then the first `MyDay::NEXT_EXCHANGES`
     * from the day's end on, soonest first, with who they are with. It leaves out an exchange with an organization no
     * longer known. It counts every exchange they planned that starts after `at`.
     */
    public function of(Prospector $holder, CalendarPeriod $day, \DateTimeImmutable $at): MyDay;
}
