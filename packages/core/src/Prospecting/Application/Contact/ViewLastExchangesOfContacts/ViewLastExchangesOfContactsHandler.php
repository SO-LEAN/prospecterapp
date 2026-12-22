<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts;

use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the follow-ups of the reader's account, so another account's contact has no last exchange.
 */
final readonly class ViewLastExchangesOfContactsHandler implements QueryHandler
{
    public function __construct(private ContactFollowUpRetriever $contactFollowUpRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(ViewLastExchangesOfContacts $query, ViewLastExchangesOfContactsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $followUps = $this->contactFollowUpRetriever->ofContacts($prospector->accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds));

        $output->present($followUps->lastExchangesOf($query->personIds));
    }
}
