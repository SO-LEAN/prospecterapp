<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class OwnSecondFactorReset extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('An administrator cannot reset their own second factor');
    }
}
