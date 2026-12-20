<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\CalendarLinksResource;
use App\Prospecting\Resource\ExchangeResource;
use App\Prospecting\TimelineResourceFactory;
use App\ToDos\Resource\ToDoLinksResource;
use App\ToDos\ToDoResourceFactory;
use Prospecter\Core\Prospecting\Application\Agenda\Calendar;
use Prospecter\Core\Prospecting\Application\Agenda\MonthInCalendar;
use Prospecter\Core\Prospecting\Application\Agenda\ViewCalendar\ViewCalendar;
use Prospecter\Core\Prospecting\Application\Agenda\ViewCalendar\ViewCalendarOutput;
use Prospecter\Core\Prospecting\Application\ToDoInList;

/**
 * Presents what Prospecting shows of the signed-in member's calendar over a period: each exchange and each to-do with
 * its links, and who they are with, by ids. Only a member with the right to manage personal data reads the calendar's
 * to-dos, because their text may hold some. The calendar says, at the time of the query, what is movable and what is
 * late among what it shows, and the month it sums up. One presenter serves one call (ADR 0085, 0217).
 */
final class CalendarPresenter implements ViewCalendarOutput
{
    public private(set) Calendar $calendar;

    /** @var array<string, ExchangeResource> by exchange id */
    public private(set) array $exchanges = [];

    /** @var list<ToDoInList> the to-dos the member reads */
    public private(set) array $toDos = [];

    /** @var array<string, ToDoLinksResource> by to-do id */
    public private(set) array $toDoLinks = [];

    /** @var list<string> the ids of the exchanges and to-dos shown that are late */
    public private(set) array $late = [];

    public private(set) ?MonthInCalendar $month = null;

    public function __construct(
        private readonly TimelineResourceFactory $timelineResourceFactory,
        public readonly CalendarLinksResource $links,
        private readonly ToDoResourceFactory $toDoResourceFactory,
        private readonly bool $readsToDos,
        private readonly ViewCalendar $query,
    ) {
    }

    public function present(Calendar $calendar): void
    {
        $this->calendar = $calendar;
        $this->toDos = $this->readsToDos ? $calendar->toDos : [];
        $movable = $calendar->movableAt($this->query->at);

        foreach ($calendar->exchanges as $exchange) {
            $this->exchanges[$exchange->id] = $this->timelineResourceFactory->createCalendarExchange($exchange, in_array($exchange->id, $movable, true));
        }

        foreach ($this->toDos as $toDo) {
            $this->toDoLinks[$toDo->id] = $this->toDoResourceFactory->linksOf($toDo);
        }

        $this->late = array_values(array_intersect($calendar->lateAt($this->query->at), [...array_keys($this->exchanges), ...array_keys($this->toDoLinks)]));
        $this->month = $calendar->monthAt($this->query->at);
    }
}
