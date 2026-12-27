<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\ToDo\KeepToDoOfAttachedContact;

final readonly class KeepToDoOfAttachedContact
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $organizationId,
        public string $toDoId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
