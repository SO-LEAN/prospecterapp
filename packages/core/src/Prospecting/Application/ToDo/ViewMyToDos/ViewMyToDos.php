<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewMyToDos;

final readonly class ViewMyToDos
{
    public function __construct(
        public string $prospectorId,
    ) {
    }
}
