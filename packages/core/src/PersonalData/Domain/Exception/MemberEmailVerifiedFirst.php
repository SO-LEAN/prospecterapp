<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * A member's profile holds the email the member signs in with: it changes only once the member verified the new one,
 * never with the profile's other contact details (ADR 0032).
 */
final class MemberEmailVerifiedFirst extends BusinessRuleViolation
{
    public static function withTheContactDetails(): self
    {
        return self::because("A member's email changes only once they verify the new one", 'email');
    }
}
