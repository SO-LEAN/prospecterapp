<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * A contact to attach is never a recipient, whoever holds them: they are erased unless a member attaches them, and
 * only their holder logs an exchange with them (ADR 0146).
 */
final class ContactToAttach extends BusinessRuleViolation
{
    public static function named(string $contact): self
    {
        return self::because(sprintf('%s waits to be attached: attach them to an organization before adding them to a campaign', $contact), 'contactId', context: ['contact' => $contact]);
    }
}
