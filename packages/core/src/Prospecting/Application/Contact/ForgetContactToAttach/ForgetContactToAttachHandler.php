<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ForgetContactToAttach;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ForgetContactToAttachHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private ContactToAttachRepository $contactsToAttach, private Events $events)
    {
    }

    public function __invoke(ForgetContactToAttach $command): void
    {
        $contactToAttach = $this->contactsToAttach->find(new ContactId($command->personId));

        if (null !== $contactToAttach) {
            $contactToAttach->forget(new MemberId($command->memberId), $command->executedAt);
            $this->contactsToAttach->remove($contactToAttach);
            $this->publishWhatHappenedTo($contactToAttach);
        }
    }
}
