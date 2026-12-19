<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Reminders\ViewMyReminders;

use Prospecter\Core\Accounts\Application\Reminders\MyReminders;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptReminders implements ViewMyRemindersOutput
{
    public private(set) MyReminders $reminders;

    public function present(MyReminders $reminders): void
    {
        $this->reminders = $reminders;
    }
}
