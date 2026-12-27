<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class InvalidBookingCode extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('A booking code must be 22 random base-62 characters long', 'code');
    }
}
