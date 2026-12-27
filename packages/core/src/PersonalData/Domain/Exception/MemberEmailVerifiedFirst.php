<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class MemberEmailVerifiedFirst extends BusinessRuleViolation
{
    public static function withTheContactDetails(): self
    {
        return self::because("A member's email changes only once they verify the new one", 'email');
    }
}
