<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\KeepToDoOfAttachedContact;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class KeepToDoOfAttachedContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ToDoRepository $toDos, private Events $events)
    {
    }

    public function __invoke(KeepToDoOfAttachedContact $command): void
    {
        try {
            $toDo = $this->toDos->get(new ToDoId($command->toDoId));
        } catch (UnknownToDo) {
            return;
        }

        if (!$toDo->isKeptForAnOrganization()) {
            $toDo->keepFor(new OrganizationId($command->organizationId), by: new MemberId($command->memberId), at: $command->executedAt);
            $this->toDos->save($toDo);
            $this->publishWhatHappenedTo($toDo);
        }
    }
}
