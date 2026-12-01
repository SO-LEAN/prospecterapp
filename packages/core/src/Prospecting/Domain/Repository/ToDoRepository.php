<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Repository;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;

interface ToDoRepository
{
    /**
     * @throws UnknownToDo
     */
    public function get(ToDoId $id): ToDo;

    public function save(ToDo $toDo): void;

    public function remove(ToDo $toDo): void;
}
