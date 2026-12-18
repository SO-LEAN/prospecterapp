<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * A contact stays in their account. Their holder transfers them only to another member of that account.
 */
final class NotAColleague extends BusinessRuleViolation
{
}
