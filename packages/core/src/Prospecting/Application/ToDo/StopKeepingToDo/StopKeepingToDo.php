<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\StopKeepingToDo;

final readonly class StopKeepingToDo
{
    public function __construct(
        public string $memberId,
        public string $organizationId,
        public string $toDoId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
