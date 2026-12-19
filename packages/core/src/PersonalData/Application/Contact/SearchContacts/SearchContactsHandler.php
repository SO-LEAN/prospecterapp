<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\SearchContacts;

use Prospecter\Core\PersonalData\Application\Contact\ContactPage;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Application\Port\ContactPageRetriever;
use Prospecter\Core\PersonalData\Application\Port\ContactTemperatureRanking;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Port\ContactsOthersHold;
use Prospecter\Core\PersonalData\Domain\Port\Readers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

final readonly class SearchContactsHandler implements QueryHandler
{
    public function __construct(
        private ContactPageRetriever $contactPageRetriever,
        private Readers $readers,
        private ContactsOthersHold $contactsOthersHold,
        private ContactTemperatureRanking $contactTemperatureRanking,
    ) {
    }

    public function __invoke(SearchContacts $query, SearchContactsOutput $output): void
    {
        $reader = $this->readers->readerFrom(new MemberId($query->readerId));
        $search = SearchKey::of($query->query);

        if (null !== $query->byTemperature) {
            $output->present($this->rankedByTemperature($reader, $search, $query, $query->byTemperature));

            return;
        }

        $page = $this->contactPageRetriever->sliceFor($reader, $search, $query->after, $query->max);

        $output->present($query->withoutOthersContacts ? $this->withoutOthersContacts($page, $reader, $search, $query->max) : $page);
    }

    /**
     * Reads every contact the search finds, has Prospecting rank them, then slices the ranking after the cursor.
     */
    private function rankedByTemperature(Reader $reader, ?SearchKey $search, SearchContacts $query, ByTemperature $ranking): ContactPage
    {
        $found = $this->everyContactFound($reader, $search, $query->max);
        $contacts = $query->withoutOthersContacts ? $this->leftToReader($found->contacts, $reader) : $found->contacts;
        $ranked = $this->contactTemperatureRanking->rankedAmong(array_map(static fn (PersonCard $contact): PersonId => new PersonId($contact->id), $contacts), $reader->id, $ranking);
        $byId = array_column($contacts, null, 'id');

        return self::sliceOf(array_map(static fn (PersonId $contact): PersonCard => $byId[$contact->value], $ranked), $query->after, $query->max, $found->possibleIntents);
    }

    /**
     * Reads the slices one after the other, until none is left.
     */
    private function everyContactFound(Reader $reader, ?SearchKey $search, int $max): ContactPage
    {
        $page = $this->contactPageRetriever->sliceFor($reader, $search, null, $max);
        $contacts = $page->contacts;

        while (null !== $page->next) {
            $page = $this->contactPageRetriever->sliceFor($reader, $search, $page->next, $max);
            $contacts = [...$contacts, ...$page->contacts];
        }

        return new ContactPage($contacts, null, $page->possibleIntents);
    }

    /**
     * The contacts that follow the cursor's. A cursor no longer listed ends the list.
     *
     * @param list<PersonCard> $contacts
     * @param list<string>     $possibleIntents
     */
    private static function sliceOf(array $contacts, ?string $after, int $max, array $possibleIntents): ContactPage
    {
        $cursor = null === $after ? -1 : array_find_key($contacts, static fn (PersonCard $contact): bool => $contact->id === $after) ?? count($contacts);
        $slice = array_slice($contacts, $cursor + 1, $max);
        $next = count($contacts) > $cursor + 1 + $max ? array_last($slice)?->id : null;

        return new ContactPage($slice, $next, $possibleIntents);
    }

    /**
     * Leaves out the contacts another member holds, and reads the next slices until the slice is full again or none
     * is left.
     */
    private function withoutOthersContacts(ContactPage $page, Reader $reader, ?SearchKey $search, int $max): ContactPage
    {
        $kept = $this->leftToReader($page->contacts, $reader);

        while (count($kept) < $max && null !== $page->next) {
            $page = $this->contactPageRetriever->sliceFor($reader, $search, $page->next, $max);
            $kept = [...$kept, ...$this->leftToReader($page->contacts, $reader)];
        }

        $shown = array_slice($kept, 0, $max);

        return new ContactPage($shown, count($kept) > $max ? array_last($shown)?->id : $page->next, $page->possibleIntents);
    }

    /**
     * @param list<PersonCard> $contacts
     *
     * @return list<PersonCard> the contacts no other member holds
     */
    private function leftToReader(array $contacts, Reader $reader): array
    {
        $heldByOthers = array_map(static fn (PersonId $person): string => $person->value, $this->contactsOthersHold->heldByOthersAmong(array_map(static fn (PersonCard $contact): PersonId => new PersonId($contact->id), $contacts), $reader->id));

        return array_values(array_filter($contacts, static fn (PersonCard $contact): bool => !in_array($contact->id, $heldByOthers, true)));
    }
}
