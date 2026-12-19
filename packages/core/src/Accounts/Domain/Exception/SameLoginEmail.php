<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * The member asks to change their email to the one they already sign in with: there is nothing to verify.
 */
final class SameLoginEmail extends BusinessRuleViolation
{
    public static function asNow(): self
    {
        return self::because('I already sign in with this email', 'email');
    }
}
