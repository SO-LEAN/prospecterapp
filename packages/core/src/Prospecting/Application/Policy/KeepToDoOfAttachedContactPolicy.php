<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDo\KeepToDoOfAttachedContact\KeepToDoOfAttachedContact;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class KeepToDoOfAttachedContactPolicy implements Policy
{
    public function __construct(private ToDoListRetriever $toDos)
    {
    }

    /**
     * @return array<string, KeepToDoOfAttachedContact> by to-do
     */
    public function __invoke(ContactAdded $event): array
    {
        $commands = [];

        foreach ($this->toDos->forContact($event->contact, $event->accountId) as $toDo) {
            $commands[$toDo->id] = new KeepToDoOfAttachedContact(
                accountId: $event->accountId->value,
                memberId: $event->by->value,
                organizationId: $event->organization->value,
                toDoId: $toDo->id,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
