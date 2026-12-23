<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class WindowOffTheQuarterHour extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('A window must start and end on a quarter hour', 'windows');
    }
}
