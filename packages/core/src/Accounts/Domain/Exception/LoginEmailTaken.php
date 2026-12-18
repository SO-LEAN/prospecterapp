<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * A member already signs in with the email: only a member removed from the inviting account comes back with it. The
 * refusal does not say who the member is or which account they belong to.
 */
final class LoginEmailTaken extends BusinessRuleViolation
{
    public static function byAMember(): self
    {
        return self::because('A member already signs in with this email', 'email');
    }
}
