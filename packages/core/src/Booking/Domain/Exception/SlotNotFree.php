<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/** Refused even when two bookers book at the same moment (ADR 0164). */
final class SlotNotFree extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('This slot was just taken', 'slot');
    }
}
