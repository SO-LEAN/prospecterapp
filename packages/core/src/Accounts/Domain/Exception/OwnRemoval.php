<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * An administrator owns the account: they cannot remove themselves from it.
 */
final class OwnRemoval extends BusinessRuleViolation
{
    public static function refused(): self
    {
        return self::because('An administrator cannot remove themselves from the account');
    }
}
