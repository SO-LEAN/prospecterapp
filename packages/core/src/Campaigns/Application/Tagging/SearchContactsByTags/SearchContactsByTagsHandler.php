<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\SearchContactsByTags;

use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Application\Port\TaggedContactsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\IdSlice;
use Prospecter\Core\Campaigns\Domain\Model\TagSelection;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class SearchContactsByTagsHandler implements QueryHandler
{
    public function __construct(
        private TaggedContactsRetriever $taggedContactsRetriever,
        private Taggers $taggers,
    ) {
    }

    public function __invoke(SearchContactsByTags $query, SearchContactsByTagsOutput $output): void
    {
        $selection = TagSelection::of($query->tags);
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $carrying = array_filter($this->taggedContactsRetriever->sourcesOfEveryContact($accountId), static fn (ContactTagSources $contact): bool => $contact->tags()->carriesAll($selection));

        $output->present(self::pageOf(array_column($carrying, 'contactId'), $query->after, $query->max));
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
