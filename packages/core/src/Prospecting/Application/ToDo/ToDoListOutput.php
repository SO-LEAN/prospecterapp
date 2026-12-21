<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo;

use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ToDoListOutput extends OutputPort
{
    /**
     * @param list<ToDoInList> $toDos
     */
    public function present(array $toDos): void;
}
