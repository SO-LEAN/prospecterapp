<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo;

use Prospecter\Core\Prospecting\Application\ToDoInList;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptToDoList implements ToDoListOutput
{
    /** @var list<ToDoInList> */
    public private(set) array $toDos;

    public function present(array $toDos): void
    {
        $this->toDos = $toDos;
    }
}
