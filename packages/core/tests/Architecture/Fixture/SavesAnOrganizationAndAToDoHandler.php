<?php

declare(strict_types=1);

namespace Tests\Core\Architecture\Fixture;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;

/**
 * A handler that changes several aggregates without a loop: it saves one through each of its repositories.
 */
final readonly class SavesAnOrganizationAndAToDoHandler
{
    public function __construct(private OrganizationRepository $organizations, private ToDoRepository $toDos)
    {
    }

    public function __invoke(OrganizationId $organizationId, ToDoId $toDoId): void
    {
        $this->organizations->save($this->organizations->get($organizationId));
        $this->toDos->save($this->toDos->get($toDoId));
    }
}
