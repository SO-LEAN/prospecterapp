<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class ClosingIsNotAMove extends BusinessRuleViolation
{
    public static function named(string $name): self
    {
        return self::because('An opportunity is won or lost by closing it, not by moving it', 'stage', context: ['stage' => $name]);
    }
}
