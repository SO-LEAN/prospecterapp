<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class SameLoginEmail extends BusinessRuleViolation
{
    public static function asNow(): self
    {
        return self::because('I already sign in with this email', 'email');
    }
}
