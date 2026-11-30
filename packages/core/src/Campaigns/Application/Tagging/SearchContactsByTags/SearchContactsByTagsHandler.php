<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\SearchContactsByTags;

use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Application\Port\TaggedContactsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\IdSlice;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\TagSelection;
use Prospecter\Core\Campaigns\Domain\Port\TaggableContacts;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The contacts of the member's account that carry every chosen tag, as their own, inherited or automatic tags. Every
 * prospector searches them, because tags are not personal data. A contact that PersonalData no longer knows is left out,
 * even before the reaction to their erasure forgets their tags.
 */
final readonly class SearchContactsByTagsHandler implements QueryHandler
{
    public function __construct(
        private TaggedContactsRetriever $taggedContactsRetriever,
        private Taggers $taggers,
        private TaggableContacts $taggableContacts,
    ) {
    }

    public function __invoke(SearchContactsByTags $query, SearchContactsByTagsOutput $output): void
    {
        $selection = TagSelection::of($query->tags);
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $carrying = array_filter($this->taggedContactsRetriever->sourcesOfEveryContact($accountId), static fn (ContactTagSources $contact): bool => $contact->tags()->carriesAll($selection));

        $output->present(self::pageOf($this->stillContacts(array_column($carrying, 'contactId'), $accountId), $query->after, $query->max));
    }

    /**
     * @param list<string> $contactIds
     *
     * @return list<string>
     */
    private function stillContacts(array $contactIds, AccountId $accountId): array
    {
        $known = $this->taggableContacts->contactsAmong(array_map(static fn (string $id): ContactId => new ContactId($id), $contactIds), $accountId);

        return array_map(static fn (ContactId $contact): string => $contact->value, $known);
    }

    /**
     * @param list<string> $contactIds
     */
    private static function pageOf(array $contactIds, ?string $after, int $max): TaggedContactPage
    {
        $slice = IdSlice::newestFirst($contactIds, $after, $max);

        return new TaggedContactPage($slice->ids, $slice->found, $slice->next);
    }
}
