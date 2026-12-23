<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\UntickToDo;

final readonly class UntickToDo
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
