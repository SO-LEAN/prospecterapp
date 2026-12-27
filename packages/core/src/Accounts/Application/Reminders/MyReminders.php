<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Reminders;

final readonly class MyReminders
{
    public function __construct(
        public bool $enabled,
        public int $minutesBefore,
    ) {
    }
}
