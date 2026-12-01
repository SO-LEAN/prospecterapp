<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\StopKeepingToDos;

final readonly class StopKeepingToDos
{
    public function __construct(
        public string $memberId,
        public string $organizationId,
        public string $toDoId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
