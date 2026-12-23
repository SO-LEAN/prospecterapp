<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Link;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * The links are few because forgetting a person or an organization costs a write per link.
 */
final class TooManyLinks extends BusinessRuleViolation
{
    public static function beyond(int $max): self
    {
        return self::because(sprintf('There can be at most %d links', $max), 'links', context: ['max' => (string) $max]);
    }
}
