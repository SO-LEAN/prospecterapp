<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\KeepToDosOfAttachedContact;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The holder kept a to-do while the contact waited to be attached. This to-do follows the contact into the
 * organization they join (ADR 0146). A to-do already kept for organizations stays as it is (ADR 0113), and so does a
 * to-do erased since. The policy sends one command per to-do for the contact (ADR 0243).
 */
final readonly class KeepToDosOfAttachedContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ToDoRepository $toDos, private Events $events)
    {
    }

    public function __invoke(KeepToDosOfAttachedContact $command): void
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
