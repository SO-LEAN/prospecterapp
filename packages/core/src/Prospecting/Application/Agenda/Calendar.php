<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;

final readonly class Calendar
{
    /**
     * @param \DateTimeImmutable       $from      the start of the period's first day
     * @param \DateTimeImmutable       $until     the start of the day after the period's last day
     * @param list<ExchangeInTimeline> $exchanges cancelled ones included, the soonest first
     * @param list<ToDoInList>         $toDos     done or not, the soonest due first, a to-do without an hour first on its day
     */
    public function __construct(
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public array $exchanges,
        public array $toDos,
        public Interlocutors $interlocutors,
    ) {
    }

    /**
     * @return list<string> exchange ids
     */
    #[\NoDiscard]
    public function movableAt(\DateTimeImmutable $at): array
    {
        return HolderIntents::offering(ExchangeIntent::MoveExchange, $this->exchanges, $at);
    }

    /**
     * @return list<string> exchange and to-do ids
     */
    #[\NoDiscard]
    public function lateAt(\DateTimeImmutable $at): array
    {
        return Overdue::among($this->exchanges, $this->toDos, $at);
    }

    /**
     * @param \DateTimeImmutable $at on the reader's clock, which tells the month each exchange falls in
     */
    #[\NoDiscard]
    public function monthAt(\DateTimeImmutable $at): ?MonthInCalendar
    {
        $month = new CalendarPeriod($this->from, $this->until)->wholeMonth();

        return null === $month ? null : MonthInCalendar::of($month, $this->exchanges, $at);
    }
}
