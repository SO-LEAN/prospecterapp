<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDo\KeepToDosOfAttachedContact\KeepToDosOfAttachedContact;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When a member adds a contact to an organization, the to-dos held while the contact was to attach follow them into
 * it (ADR 0146), one command per to-do for the contact (ADR 0243).
 */
final readonly class KeepToDosOfAttachedContactPolicy implements Policy
{
    public function __construct(private ToDoListRetriever $toDos)
    {
    }

    /**
     * @return array<string, KeepToDosOfAttachedContact> by to-do
     */
    public function __invoke(ContactAdded $event): array
    {
        $commands = [];

        foreach ($this->toDos->forContact($event->contact, $event->accountId) as $toDo) {
            $commands[$toDo->id] = new KeepToDosOfAttachedContact(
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
