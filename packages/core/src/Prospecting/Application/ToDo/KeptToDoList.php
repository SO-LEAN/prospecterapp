<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo;

use Prospecter\Core\Prospecting\Application\ToDoInList;

final class KeptToDoList implements ToDoListOutput
{
    /** @var list<ToDoInList> */
    public private(set) array $toDos;

    public function present(array $toDos): void
    {
        $this->toDos = $toDos;
    }
}
