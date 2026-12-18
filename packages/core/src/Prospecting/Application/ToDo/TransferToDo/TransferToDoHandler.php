<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\TransferToDo;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The holder transferred the to-do's contact to a colleague. The to-do goes to the colleague while it is still to do.
 * A to-do erased since stays erased. The policy sends one command per to-do for the contact (ADR 0243).
 */
final readonly class TransferToDoHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ToDoRepository $toDos, private Events $events)
    {
    }

    public function __invoke(TransferToDo $command): void
    {
        try {
            $toDo = $this->toDos->get(new ToDoId($command->toDoId));
        } catch (UnknownToDo) {
            return;
        }

        $toDo->transferTo(new MemberId($command->colleagueId), by: new MemberId($command->memberId), at: $command->executedAt);
        $this->toDos->save($toDo);
        $this->publishWhatHappenedTo($toDo);
    }
}
