<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\NoteToDo;

final readonly class NoteToDo
{
    /**
     * @param string      $dueOn `Y-m-d`
     * @param string|null $dueAt `H:i`
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $personId,
        public string $text,
        public string $dueOn,
        public ?string $dueAt,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
