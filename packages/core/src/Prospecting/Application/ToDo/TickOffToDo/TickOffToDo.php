<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\TickOffToDo;

final readonly class TickOffToDo
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
