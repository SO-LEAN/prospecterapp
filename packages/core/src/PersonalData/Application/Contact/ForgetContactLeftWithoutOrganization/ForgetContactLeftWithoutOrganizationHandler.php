<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ForgetContactLeftWithoutOrganization;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Port\Readers;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ForgetContactLeftWithoutOrganizationHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private PersonRepository $persons, private Readers $readers, private Events $events)
    {
    }

    public function __invoke(ForgetContactLeftWithoutOrganization $command): void
    {
        $reader = $this->readers->readerFrom(new MemberId($command->readerId));
        $contact = $this->persons->ofIds([new PersonId($command->contactId)])[0] ?? null;

        if (null === $contact) {
            return;
        }

        $contact->forget(by: $reader, at: $command->executedAt);
        $this->persons->remove($contact);
        $this->publishWhatHappenedTo($contact);
    }
}
