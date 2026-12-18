<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\TransferContact;

use Prospecter\Core\Prospecting\Domain\Exception\NotAContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The holder of a contact to attach transfers them to a colleague of the account (ADR 0146). The colleague holds
 * them from then on.
 */
final readonly class TransferContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ContactToAttachRepository $contactsToAttach,
        private Prospectors $prospectors,
        private Events $events,
    ) {
    }

    public function __invoke(TransferContact $command): void
    {
        $toAttach = $this->contactToAttach(new ContactId($command->contactId));
        $colleague = $this->prospectors->prospectorFrom(new MemberId($command->colleagueId));
        $toAttach->transferTo($colleague, new MemberId($command->prospectorId), $command->executedAt);
        $this->contactsToAttach->save($toAttach);
        $this->publishWhatHappenedTo($toAttach);
    }

    /**
     * @throws NotAContactToAttach
     */
    private function contactToAttach(ContactId $contact): ContactToAttach
    {
        return $this->contactsToAttach->find($contact)
            ?? throw NotAContactToAttach::because('Only a contact to attach is transferred: an attached contact belongs to the whole account', context: ['contactId' => $contact->value]);
    }
}
