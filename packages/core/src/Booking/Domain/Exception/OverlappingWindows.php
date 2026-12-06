<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\Booking\Domain\Model\Weekday;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * A day's windows do not overlap. Two windows that touch, one ending as the other starts, do not overlap.
 */
final class OverlappingWindows extends BusinessRuleViolation
{
    public static function on(Weekday $weekday): self
    {
        return self::because('A day\'s windows must not overlap', 'windows', context: ['weekday' => $weekday->value]);
    }
}
