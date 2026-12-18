<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\TransferToDo;

final readonly class TransferToDo
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $colleagueId,
        public string $toDoId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
