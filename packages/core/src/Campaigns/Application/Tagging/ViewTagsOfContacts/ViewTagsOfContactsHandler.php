<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Port\ContactTagsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewTagsOfContactsHandler implements QueryHandler
{
    public function __construct(
        private ContactTagsRetriever $contactTagsRetriever,
        private Taggers $taggers,
    ) {
    }

    public function __invoke(ViewTagsOfContacts $query, ViewTagsOfContactsOutput $output): void
    {
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $contacts = array_map(static fn (string $contact): ContactId => new ContactId($contact), $query->contactIds);
        $output->present($this->contactTagsRetriever->sourcesOf($accountId, $contacts));
    }
}
