<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

final readonly class Reminders
{
    public function __construct(
        public bool $enabled,
        public ReminderDelay $delay,
    ) {
    }

    public static function byDefault(): self
    {
        return new self(true, ReminderDelay::TenMinutes);
    }
}
