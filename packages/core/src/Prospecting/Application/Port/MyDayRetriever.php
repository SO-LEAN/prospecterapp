<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\MyDay;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

interface MyDayRetriever
{
    /**
     * Soonest first.
     */
    public function of(Prospector $holder, CalendarPeriod $day, \DateTimeImmutable $at): MyDay;
}
