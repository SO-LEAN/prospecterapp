<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\Accounts\Domain\Exception\ReminderDelayNotOffered;

enum ReminderDelay: int
{
    case OnTime = 0;
    case FiveMinutes = 5;
    case TenMinutes = 10;
    case FifteenMinutes = 15;
    case HalfAnHour = 30;
    case AnHour = 60;

    /**
     * @throws ReminderDelayNotOffered
     */
    public static function ofMinutes(int $minutes): self
    {
        return self::tryFrom($minutes) ?? throw ReminderDelayNotOffered::of($minutes);
    }
}
