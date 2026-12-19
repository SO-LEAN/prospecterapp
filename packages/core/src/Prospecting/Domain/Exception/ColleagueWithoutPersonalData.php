<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * Only a member with the right to manage personal data holds a contact to attach (ADR 0146). Their holder transfers
 * them only to such a colleague.
 */
final class ColleagueWithoutPersonalData extends BusinessRuleViolation
{
}
