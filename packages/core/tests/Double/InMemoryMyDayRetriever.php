<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Agenda\AgendaInterlocutors;
use Prospecter\Core\Prospecting\Application\Agenda\MyDay;
use Prospecter\Core\Prospecting\Application\Port\MyDayRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads a prospector's day from the in-memory agenda, as the adapter reads it, with who the exchanges are with.
 */
final readonly class InMemoryMyDayRetriever implements MyDayRetriever
{
    public function __construct(private InMemoryAgendaRetriever $agenda, private AgendaInterlocutors $agendaInterlocutors)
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
