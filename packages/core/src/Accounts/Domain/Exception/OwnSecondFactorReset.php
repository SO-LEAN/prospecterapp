<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * Another administrator resets an administrator's lost second factor: nobody turns their own off.
 */
final class OwnSecondFactorReset extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('An administrator cannot reset their own second factor');
    }
}
