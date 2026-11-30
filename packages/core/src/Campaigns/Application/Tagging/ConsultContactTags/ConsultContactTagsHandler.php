<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags;

use Prospecter\Core\Campaigns\Application\Port\ContactTagsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\Campaigns\Domain\Service\TaggableHolders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Every tag that contacts of the member's account carry: their own, inherited and automatic tags (ADR 0141). A person
 * who is not a contact of the account is unknown.
 */
final readonly class ConsultContactTagsHandler implements QueryHandler
{
    public function __construct(
        private ContactTagsRetriever $contactTagsRetriever,
        private Taggers $taggers,
        private TaggableHolders $holders,
    ) {
    }

    public function __invoke(ConsultContactTags $query, ConsultContactTagsOutput $output): void
    {
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $contacts = array_map(static fn (string $contact): ContactId => new ContactId($contact), $query->contactIds);
        $this->holders->ensureContactsOf($accountId, $contacts);
        $output->present(array_map(ContactTagsResponse::of(...), $this->contactTagsRetriever->sourcesOf($accountId, $contacts)));
    }
}
