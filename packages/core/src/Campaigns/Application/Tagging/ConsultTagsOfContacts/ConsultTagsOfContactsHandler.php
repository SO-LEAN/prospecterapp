<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultTagsOfContacts;

use Prospecter\Core\Campaigns\Application\Port\ContactTagsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags\ContactTagsResponse;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\Campaigns\Domain\Service\TaggableHolders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The tags of a page of contacts: their own, inherited and automatic tags (ADR 0141). It leaves out a person who is not
 * a contact of the account. For a moment, the contacts' search may still list a contact that a member just erased.
 * `ConsultContactTags` gives one contact's tags.
 */
final readonly class ConsultTagsOfContactsHandler implements QueryHandler
{
    public function __construct(
        private ContactTagsRetriever $contactTagsRetriever,
        private Taggers $taggers,
        private TaggableHolders $holders,
    ) {
    }

    public function __invoke(ConsultTagsOfContacts $query, ConsultTagsOfContactsOutput $output): void
    {
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $contacts = array_map(static fn (string $contact): ContactId => new ContactId($contact), $query->contactIds);
        $known = $this->holders->contactsAmong($accountId, $contacts);
        $output->present(array_map(ContactTagsResponse::of(...), $this->contactTagsRetriever->sourcesOf($accountId, $known)));
    }
}
