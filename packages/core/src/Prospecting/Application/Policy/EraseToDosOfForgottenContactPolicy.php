<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDo\EraseToDosOfForgottenContact\EraseToDosOfForgottenContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When PersonalData forgets a contact, the contact's to-dos are erased, one command per to-do (ADR 0243).
 */
final readonly class EraseToDosOfForgottenContactPolicy implements Policy
{
    public function __construct(private ToDoListRetriever $toDos)
    {
    }

    /**
     * @return array<string, EraseToDosOfForgottenContact> by to-do
     */
    public function __invoke(ContactForgotten $event): array
    {
        $commands = [];

        foreach ($this->toDos->forContact(new ContactId($event->personId), new AccountId($event->accountId)) as $toDo) {
            $commands[$toDo->id] = new EraseToDosOfForgottenContact(
                accountId: $event->accountId,
                memberId: $event->memberId,
                toDoId: $toDo->id,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
