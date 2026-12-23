<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class PeriodEndsBeforeItStarts extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('An inactive period cannot end before its first day', 'lastDay');
    }
}
