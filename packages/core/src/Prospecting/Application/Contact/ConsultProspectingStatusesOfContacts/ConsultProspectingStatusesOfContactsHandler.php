<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultProspectingStatusesOfContacts;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the follow-ups of the reader's account. A contact without one, or another account's contact, was never
 * contacted.
 */
final readonly class ConsultProspectingStatusesOfContactsHandler implements QueryHandler
{
    public function __construct(private ContactFollowUpRepository $followUps, private Prospectors $prospectors)
    {
    }

    public function __invoke(ConsultProspectingStatusesOfContacts $query, ConsultProspectingStatusesOfContactsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $statuses = array_fill_keys($query->personIds, ProspectingStatus::NeverContacted->value);

        foreach ($this->followUps->ofContacts($prospector->accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds)) as $followUp) {
            $statuses[$followUp->contact()->value] = $followUp->prospectingStatus()->value;
        }

        $output->present($statuses);
    }
}
