<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewToDos;

final readonly class ViewToDos
{
    public function __construct(
        public string $prospectorId,
        public string $personId,
    ) {
    }
}
