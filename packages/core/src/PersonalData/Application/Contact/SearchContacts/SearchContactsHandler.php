<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\SearchContacts;

use Prospecter\Core\PersonalData\Application\Contact\ContactPage;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Application\Port\ContactPageRetriever;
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
    ) {
    }

    public function __invoke(SearchContacts $query, SearchContactsOutput $output): void
    {
        $reader = $this->readers->readerFrom(new MemberId($query->readerId));
        $search = SearchKey::of($query->query);
        $page = $this->contactPageRetriever->sliceFor($reader, $search, $query->after, $query->max);

        $output->present($query->withoutOthersContacts ? $this->withoutOthersContacts($page, $reader, $search, $query->max) : $page);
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
