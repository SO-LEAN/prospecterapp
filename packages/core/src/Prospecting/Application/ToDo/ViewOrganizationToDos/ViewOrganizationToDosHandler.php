<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewOrganizationToDos;

use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDo\ToDoListOutput;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ViewOrganizationToDosHandler implements QueryHandler
{
    public function __construct(
        private ToDoListRetriever $toDoListRetriever,
    ) {
    }

    public function __invoke(ViewOrganizationToDos $query, ToDoListOutput $output): void
    {
        $output->present($this->toDoListRetriever->ofOrganization(new OrganizationId($query->organizationId)));
    }
}
