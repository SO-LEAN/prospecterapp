<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewContactTags;

use Prospecter\Core\Campaigns\Application\Port\ContactTagsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\ContactTagsResponse;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\Campaigns\Domain\Service\TaggableHolders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Every tag that a contact of the member's account carries: their own, inherited and automatic tags (ADR 0141). A
 * person who is not a contact of the account is unknown. `ViewTagsOfContacts` gives a page of contacts' tags.
 */
final readonly class ViewContactTagsHandler implements QueryHandler
{
    public function __construct(
        private ContactTagsRetriever $contactTagsRetriever,
        private Taggers $taggers,
        private TaggableHolders $holders,
    ) {
    }

    public function __invoke(ViewContactTags $query, ViewContactTagsOutput $output): void
    {
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $contact = [new ContactId($query->contactId)];
        $this->holders->ensureContactsOf($accountId, $contact);
        $output->present(ContactTagsResponse::of($this->contactTagsRetriever->sourcesOf($accountId, $contact)[0]));
    }
}
