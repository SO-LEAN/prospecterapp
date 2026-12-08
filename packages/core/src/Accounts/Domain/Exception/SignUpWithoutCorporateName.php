<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * An organization needs its corporate name to sign up.
 */
final class SignUpWithoutCorporateName extends BusinessRuleViolation
{
}
