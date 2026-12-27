<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class OpportunityWithoutOrganization extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('An opportunity deals with an organization, or is opened from an exchange', 'organizationId');
    }
}
