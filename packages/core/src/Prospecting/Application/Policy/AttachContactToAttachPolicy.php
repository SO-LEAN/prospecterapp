<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Contact\AttachContactToAttach\AttachContactToAttach;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class AttachContactToAttachPolicy implements Policy
{
    public function __invoke(ContactAdded $event): AttachContactToAttach
    {
        return new AttachContactToAttach(
            memberId: $event->by->value,
            organizationId: $event->organization->value,
            contactId: $event->contact->value,
            executedAt: $event->occurredAt,
        );
    }
}
