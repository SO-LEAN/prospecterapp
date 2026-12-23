<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Reminders\ChangeMyReminders;

final readonly class ChangeMyReminders
{
    public function __construct(
        public string $memberId,
        public bool $enabled,
        public int $minutesBefore,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
