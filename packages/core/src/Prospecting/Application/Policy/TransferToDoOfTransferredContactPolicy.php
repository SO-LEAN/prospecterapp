<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDo\TransferToDo\TransferToDo;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachTransferred;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class TransferToDoOfTransferredContactPolicy implements Policy
{
    public function __construct(private ToDoListRetriever $toDos)
    {
    }

    /**
     * @return array<string, TransferToDo> by to-do
     */
    public function __invoke(ContactToAttachTransferred $event): array
    {
        $commands = [];

        foreach ($this->toDos->forContact($event->contact, $event->accountId) as $toDo) {
            $commands[$toDo->id] = new TransferToDo(
                accountId: $event->accountId->value,
                memberId: $event->by->value,
                colleagueId: $event->colleague->value,
                toDoId: $toDo->id,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
