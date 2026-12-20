<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;

/**
 * A prospector's calendar over a period, with who its exchanges are with. The reader holds every exchange in it. So an
 * exchange offers them what its state offers its holder. The exchanges show at their instant. The to-dos show on their
 * written days, never converted (ADR 0134). Its client asks what is movable and what is late at the time of reading,
 * and the month it sums up.
 */
final readonly class Calendar
{
    /**
     * @param \DateTimeImmutable       $from      the start of the period's first day
     * @param \DateTimeImmutable       $until     the start of the day after the period's last day
     * @param list<ExchangeInTimeline> $exchanges the exchanges the prospector holds in the period, cancelled ones
     *                                            too, whose interlocutor is still known, at their moment, the soonest
     *                                            first
     * @param list<ToDoInList>         $toDos     the to-dos the prospector holds that are due on a day of the period,
     *                                            done or not, the soonest due first; a to-do without an hour comes
     *                                            before the same day's to-dos with an hour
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
     * @return list<string> the ids of the exchanges the prospector may move at that time by dragging them
     */
    #[\NoDiscard]
    public function movableAt(\DateTimeImmutable $at): array
    {
        return HolderIntents::offering(ExchangeIntent::MoveExchange, $this->exchanges, $at);
    }

    /**
     * @return list<string> the ids of the exchanges and to-dos late at that time: a planned exchange whose slot has
     *                      ended, or a to-do not done whose hour or day has passed
     */
    #[\NoDiscard]
    public function lateAt(\DateTimeImmutable $at): array
    {
        return Overdue::among($this->exchanges, $this->toDos, $at);
    }

    /**
     * The time of reading is on the reader's clock, which tells the month each exchange falls in.
     *
     * @return ?MonthInCalendar the month the period holds whole, summed up at that time, or none
     */
    #[\NoDiscard]
    public function monthAt(\DateTimeImmutable $at): ?MonthInCalendar
    {
        $month = new CalendarPeriod($this->from, $this->until)->wholeMonth();

        return null === $month ? null : MonthInCalendar::of($month, $this->exchanges, $at);
    }
}
