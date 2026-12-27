<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\EraseContactLeftUnattached;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;

/**
 * A schedule may ask twice for the same contact, or twice at once: the contact is erased only once.
 */
final readonly class EraseContactLeftUnattachedHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ContactToAttachRepository $contactsToAttach, private Events $events)
    {
    }

    public function __invoke(EraseContactLeftUnattached $command): void
    {
        $contactToAttach = $this->contactsToAttach->find(new ContactId($command->personId));

        if ($contactToAttach instanceof ContactToAttach && $contactToAttach->isLeftUnattachedAt($command->executedAt)) {
            $contactToAttach->eraseLeftUnattached($command->executedAt);
            $this->contactsToAttach->remove($contactToAttach);
            $this->publishWhatHappenedTo($contactToAttach);
        }
    }
}
