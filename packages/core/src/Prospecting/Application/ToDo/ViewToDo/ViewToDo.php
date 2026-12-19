<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewToDo;

/**
 * Reads one to-do and what its state offers.
 */
final readonly class ViewToDo
{
    public function __construct(
        public string $id,
    ) {
    }
}
