<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWhatIsToProcess;

use Prospecter\Core\Prospecting\Application\Agenda\Interlocutors;
use Prospecter\Core\Prospecting\Application\ContactToAttachInList;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\ToDoInList;

final readonly class WhatIsToProcess
{
    /**
     * @param list<ExchangeInTimeline>    $exchanges        the oldest first
     * @param array<string, list<string>> $possibleIntents  intent names, by exchange id
     * @param list<ToDoInList>            $toDos            the most overdue first
     * @param array<string, int>          $daysOverdue      by to-do id, none for a to-do due on the reading day
     * @param list<ContactToAttachInList> $contactsToAttach the next to be erased first (ADR 0146)
     */
    public function __construct(public array $exchanges, public array $possibleIntents, public array $toDos, public array $daysOverdue, public array $contactsToAttach, public Interlocutors $interlocutors, public int $toFollowUp)
    {
    }
}
