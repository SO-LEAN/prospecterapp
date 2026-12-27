<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class LastAdministrator extends BusinessRuleViolation
{
    public static function wouldLeave(): self
    {
        return self::because('The account needs an administrator', 'roles');
    }
}
