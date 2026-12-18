<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\HandOverContactToAttach;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Hands a removed member's contact to attach over to the administrator who removed them. What the former holder logged
 * with the contact stays theirs. Nothing happens once the contact is attached, erased or held by another member.
 */
final readonly class HandOverContactToAttachHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ContactToAttachRepository $contactsToAttach, private Prospectors $prospectors, private Events $events)
    {
    }

    public function __invoke(HandOverContactToAttach $command): void
    {
        $contactToAttach = $this->contactsToAttach->find(new ContactId($command->contactId));

        if (null !== $contactToAttach && $contactToAttach->isHeldBy(new MemberId($command->formerHolderId))) {
            $contactToAttach->passOnTo($this->prospectors->prospectorFrom(new MemberId($command->holderId)), $command->executedAt);
            $this->contactsToAttach->save($contactToAttach);
            $this->publishWhatHappenedTo($contactToAttach);
        }
    }
}
