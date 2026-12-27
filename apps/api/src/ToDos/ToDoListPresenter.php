<?php

declare(strict_types=1);

namespace App\ToDos;

use App\ToDos\Resource\ToDoLinksResource;
use App\ToDos\Resource\ToDoListLinksResource;
use Prospecter\Core\Prospecting\Application\ToDo\ToDoListOutput;
use Prospecter\Core\Prospecting\Application\ToDoInList;

final class ToDoListPresenter implements ToDoListOutput
{
    /** @var list<ToDoInList> */
    public private(set) array $toDos;

    /** @var array<string, ToDoLinksResource> by to-do id */
    public private(set) array $links = [];

    public function __construct(
        private readonly ToDoResourceFactory $toDoResourceFactory,
        public readonly ToDoListLinksResource $listLinks,
    ) {
    }

    /**
     * @param list<ToDoInList> $toDos
     */
    public function present(array $toDos): void
    {
        $this->toDos = $toDos;
        $this->links = array_combine(
            array_map(static fn (ToDoInList $toDo): string => $toDo->id, $toDos),
            array_map($this->toDoResourceFactory->linksOf(...), $toDos),
        );
    }
}
