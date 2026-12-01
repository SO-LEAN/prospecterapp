<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\StopKeepingToDos;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An organization that is no longer prospected takes its to-dos along, as it does its exchanges. The policy sends one
 * command per to-do it keeps (ADR 0243). A to-do still kept for another organization is saved. Another one is erased
 * by its own command (EraseToDoLeftWithoutOrganization). A to-do erased since is left alone.
 */
final readonly class StopKeepingToDosHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ToDoRepository $toDos,
        private Events $events,
    ) {
    }

    public function __invoke(StopKeepingToDos $command): void
    {
        try {
            $toDo = $this->toDos->get(new ToDoId($command->toDoId));
        } catch (UnknownToDo) {
            return;
        }

        $toDo->stopKeepingFor(new OrganizationId($command->organizationId), by: new MemberId($command->memberId), at: $command->executedAt);

        if ($toDo->isKeptForAnOrganization()) {
            $this->toDos->save($toDo);
        }

        $this->publishWhatHappenedTo($toDo);
    }
}
