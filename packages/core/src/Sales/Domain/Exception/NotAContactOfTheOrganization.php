<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class NotAContactOfTheOrganization extends BusinessRuleViolation
{
    public static function refused(ContactId $interlocutor): self
    {
        return self::because('The interlocutor is not a contact of the organization the opportunity deals with', 'interlocutorId', context: ['interlocutor' => $interlocutor->value]);
    }
}
