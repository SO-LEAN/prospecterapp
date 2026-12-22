<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewProspectingStatusesOfContacts;

use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the follow-ups of the reader's account. A contact without one, or another account's contact, was never
 * contacted.
 */
final readonly class ViewProspectingStatusesOfContactsHandler implements QueryHandler
{
    public function __construct(private ContactFollowUpRetriever $contactFollowUpRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(ViewProspectingStatusesOfContacts $query, ViewProspectingStatusesOfContactsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $followUps = $this->contactFollowUpRetriever->ofContacts($prospector->accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds));

        $output->present($followUps->statusesOf($query->personIds));
    }
}
