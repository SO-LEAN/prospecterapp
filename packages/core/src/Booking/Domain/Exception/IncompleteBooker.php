<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class IncompleteBooker extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('A booker must give their first name, last name, phone number and e-mail address');
    }
}
