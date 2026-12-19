<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Reminders\ViewMyReminders;

final readonly class ViewMyReminders
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
