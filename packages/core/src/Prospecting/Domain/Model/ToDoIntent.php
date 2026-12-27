<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum ToDoIntent
{
    case ReviseToDo;
    case TickOffToDo;
    case UntickToDo;
    case EraseToDo;
}
