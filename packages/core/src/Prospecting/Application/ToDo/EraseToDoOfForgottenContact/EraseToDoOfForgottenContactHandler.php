<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\EraseToDoOfForgottenContact;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Unlike an exchange, a to-do is no commercial history to keep, and its text may hold the contact's personal data
 * (ADR 0113).
 */
final readonly class EraseToDoOfForgottenContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ToDoRepository $toDos,
        private Events $events,
    ) {
    }

    public function __invoke(EraseToDoOfForgottenContact $command): void
    {
        try {
            $toDo = $this->toDos->get(new ToDoId($command->toDoId));
        } catch (UnknownToDo) {
            return;
        }

        $toDo->erase(by: new MemberId($command->memberId), at: $command->executedAt);
        $this->toDos->remove($toDo);
        $this->publishWhatHappenedTo($toDo);
    }
}
