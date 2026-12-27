<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class AlreadyBooked extends BusinessRuleViolation
{
    public static function at(\DateTimeImmutable $slot): self
    {
        return self::because('You already have an appointment', 'email', context: ['appointment' => $slot->format(\DATE_ATOM)]);
    }
}
