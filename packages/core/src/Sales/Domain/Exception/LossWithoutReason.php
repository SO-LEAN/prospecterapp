<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class LossWithoutReason extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('A lost opportunity says why it was lost', 'reason');
    }
}
