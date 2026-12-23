<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class LoginEmailTaken extends BusinessRuleViolation
{
    public static function byAMember(): self
    {
        return self::because('A member already signs in with this email', 'email');
    }
}
