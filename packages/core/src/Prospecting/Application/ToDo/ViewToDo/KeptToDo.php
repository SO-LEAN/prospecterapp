<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewToDo;

use Prospecter\Core\Prospecting\Application\ToDoInList;

final class KeptToDo implements ViewToDoOutput
{
    public private(set) ToDoInList $toDo;

    public function present(ToDoInList $toDo): void
    {
        $this->toDo = $toDo;
    }
}
