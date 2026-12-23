<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Contact\ForgetContactToAttach\ForgetContactToAttach;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When PersonalData forgets a contact, a contact to attach Prospecting still keeps for that person is no longer to
 * attach. The member who erased the contact is the author.
 */
final readonly class ForgetContactToAttachPolicy implements Policy
{
    public function __invoke(ContactForgotten $event): ForgetContactToAttach
    {
        return new ForgetContactToAttach(
            accountId: $event->accountId,
            memberId: $event->memberId,
            personId: $event->personId,
            executedAt: $event->occurredAt,
        );
    }
}
