<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * An organization without a SIRET has no establishment in the directory to compare it with, unless one is chosen.
 */
final class NoEstablishmentToCompare extends BusinessRuleViolation
{
    public static function for(string $organization): self
    {
        return self::because(sprintf('%s has no SIRET to compare with the directory', $organization), 'siret', context: ['organization' => $organization]);
    }
}
