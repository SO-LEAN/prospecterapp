<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class NoChannelOffered extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('Booking must offer at least one channel', 'channels');
    }
}
