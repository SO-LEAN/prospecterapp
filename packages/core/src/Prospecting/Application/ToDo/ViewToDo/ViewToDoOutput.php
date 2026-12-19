<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewToDo;

use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewToDoOutput extends OutputPort
{
    public function present(ToDoInList $toDo): void;
}
