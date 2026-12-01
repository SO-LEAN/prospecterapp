<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDo\StopKeepingToDos\StopKeepingToDos;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When the account stops prospecting an organization, the organization stops keeping its to-dos, one command per to-do
 * it keeps (ADR 0243).
 */
final readonly class StopKeepingToDosPolicy implements Policy
{
    public function __construct(private ToDoListRetriever $toDos)
    {
    }

    /**
     * @return array<string, StopKeepingToDos> by to-do
     */
    public function __invoke(ProspectingStopped $event): array
    {
        $commands = [];

        foreach ($this->toDos->keptFor($event->organization) as $toDo) {
            $commands[$toDo->id] = new StopKeepingToDos(
                memberId: $event->by->value,
                organizationId: $event->organization->value,
                toDoId: $toDo->id,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
