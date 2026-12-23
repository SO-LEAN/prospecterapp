<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * The provider's consent screen lets the member untick the calendar access.
 */
final class IncompleteGrant extends BusinessRuleViolation
{
    public static function ofTheCalendar(): self
    {
        return self::because('The access granted does not include the calendar');
    }
}
