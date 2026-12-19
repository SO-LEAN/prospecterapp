<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\ViewToDos;

/**
 * Reads a contact's to-dos. The to-dos still to do come first, then those done.
 */
final readonly class ViewToDos
{
    public function __construct(
        public string $prospectorId,
        public string $personId,
    ) {
    }
}
