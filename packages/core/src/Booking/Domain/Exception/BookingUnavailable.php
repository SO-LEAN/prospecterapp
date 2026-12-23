<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/** The refusal never says why the link offers nothing (ADR 0153). */
final class BookingUnavailable extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('This booking link offers no slots');
    }
}
