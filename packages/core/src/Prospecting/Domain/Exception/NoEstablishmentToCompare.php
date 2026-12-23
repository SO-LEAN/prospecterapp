<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class NoEstablishmentToCompare extends BusinessRuleViolation
{
    public static function for(string $organization): self
    {
        return self::because(sprintf('%s has no SIRET to compare with the directory', $organization), 'siret', context: ['organization' => $organization]);
    }
}
