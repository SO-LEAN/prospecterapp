<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultColleaguesToTransferTo;

use Prospecter\Core\Prospecting\Application\Port\ContactsToAttachRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The colleagues a contact to attach may go to: the members of the holder's account who manage personal data
 * (ADR 0146). A member who does not hold the contact transfers them to nobody.
 */
final readonly class ConsultColleaguesToTransferToHandler implements QueryHandler
{
    public function __construct(private ContactsToAttachRetriever $contactsToAttachRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(ConsultColleaguesToTransferTo $query, ConsultColleaguesToTransferToOutput $output): void
    {
        $holder = new MemberId($query->prospectorId);
        if (null === $this->contactsToAttachRetriever->findHeldBy($holder, new ContactId($query->personId))) {
            $output->present([]);

            return;
        }

        $me = $this->prospectors->prospectorFrom($holder);
        $members = $this->prospectors->prospectorsFrom(array_map(static fn (string $id): MemberId => new MemberId($id), $query->memberIds));
        $colleagues = array_filter($members, static fn (Prospector $member): bool => $member->mayReceiveAContactToAttachFrom($me));
        $output->present(array_values(array_map(static fn (Prospector $colleague): string => $colleague->id->value, $colleagues)));
    }
}
