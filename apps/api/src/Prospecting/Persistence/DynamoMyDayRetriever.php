<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use Prospecter\Core\Prospecting\Application\Agenda\AgendaInterlocutors;
use Prospecter\Core\Prospecting\Application\Agenda\MyDay;
use Prospecter\Core\Prospecting\Application\Port\MyDayRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads a member's day from their agenda (`DynamoAgendaRetriever`): the day's exchanges, the next ones, and the count
 * of those to come. It then reads who they are with (`AgendaInterlocutors`). It does not restore the exchanges (ADR
 * 0088).
 */
final readonly class DynamoMyDayRetriever implements MyDayRetriever
{
    public function __construct(private DynamoAgendaRetriever $agenda, private AgendaInterlocutors $agendaInterlocutors)
    {
    }

    public function of(Prospector $holder, CalendarPeriod $day, \DateTimeImmutable $at): MyDay
    {
        $today = $this->agenda->plannedIn($holder, $day);
        $next = $this->agenda->firstPlannedFrom($holder, $day->until, MyDay::NEXT_EXCHANGES);
        $interlocutors = $this->agendaInterlocutors->of($holder, [...$today, ...$next]);

        return new MyDay($interlocutors->known($today), $interlocutors->known($next), $interlocutors, $this->agenda->countPlannedAfter($holder, $at));
    }
}
