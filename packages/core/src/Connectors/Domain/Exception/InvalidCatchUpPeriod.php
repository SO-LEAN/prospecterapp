<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/** A catch-up reads one of the periods the member chooses from, and nothing else (ADR 0176). */
final class InvalidCatchUpPeriod extends BusinessRuleViolation
{
    public static function named(string $period): self
    {
        return self::because('A catch-up reads the last 12, 24 or 36 months, or the whole mailbox', 'period', context: ['period' => $period]);
    }
}
