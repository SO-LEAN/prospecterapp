<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Prospecting\Application\Contact\HandOverContactToAttach\HandOverContactToAttach;
use Prospecter\Core\Prospecting\Application\Port\ContactsToAttachRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * When an administrator removes a member, the contacts to attach the member held come to the administrator (ADR 0075),
 * one command per contact (ADR 0243).
 */
final readonly class HandOverContactsOfRemovedMemberPolicy implements Policy
{
    public function __construct(private ContactsToAttachRetriever $contactsToAttach)
    {
    }

    /**
     * @return array<string, HandOverContactToAttach> by contact
     */
    public function __invoke(MemberRemoved $event): array
    {
        $commands = [];

        foreach ($this->contactsToAttach->heldBy(new MemberId($event->memberId)) as $contact) {
            $commands[$contact->personId] = new HandOverContactToAttach(contactId: $contact->personId, formerHolderId: $event->memberId, holderId: $event->removedBy, executedAt: $event->occurredAt);
        }

        return $commands;
    }
}
