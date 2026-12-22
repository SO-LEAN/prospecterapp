<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\ContactListResource;
use App\PersonalData\Input\ContactListQuery;
use App\Shared\Links;
use Prospecter\Core\PersonalData\Application\Contact\ContactPage;
use Prospecter\Core\PersonalData\Application\Contact\SearchContacts\KeptContactPage;
use Prospecter\Core\PersonalData\Application\Contact\SearchContacts\SearchContacts;
use Prospecter\Core\PersonalData\Application\Contact\ViewContactsIntents\KeptContactsIntents;
use Prospecter\Core\PersonalData\Application\Contact\ViewContactsIntents\ViewContactsIntents;
use Prospecter\Core\PersonalData\Application\Person\ViewPersons\KeptPersons;
use Prospecter\Core\PersonalData\Application\Person\ViewPersons\ViewPersons;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\KeptContactsFound;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\WhichContactsAreFoundBy;
use Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts\ArrangeContacts;
use Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts\KeptArrangedContacts;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes the contacts of a member's account (ADR 0217). The newest first, with every contact, PersonalData reads a
 * page of cards, unmasked or masked, and links it. When the member asks for an order, some temperatures or to leave
 * out the contacts a colleague holds, Prospecting arranges the contacts on the API's clock, among those PersonalData
 * finds by name for a text, and PersonalData gives their cards and what the member may do with them. A contact without
 * a card is left out, and a slice left out whole reads the next one. Prospecting gives each contact's organizations,
 * and Campaigns the tags each one carries, joined by the contacts' ids.
 */
final readonly class ContactSearchComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $searchContacts,
        #[Target]
        private QueryHandler $whichContactsAreFoundBy,
        #[Target]
        private QueryHandler $arrangeContacts,
        #[Target]
        private QueryHandler $viewPersons,
        #[Target]
        private QueryHandler $viewContactsIntents,
        private ContactsInList $contactsInList,
        private Links $links,
        private ClockInterface $clock,
    ) {
    }

    public function search(string $memberId, ContactListQuery $query): ContactListResource
    {
        $presenter = new ContactPagePresenter($this->links, $query);
        $presenter->present(self::isArranged($query) ? $this->arranged($memberId, $query) : $this->searched($memberId, $query));

        return new ContactListResource(array_values($this->contactsInList->ofCards($memberId, $presenter->page->contacts)), $presenter->links);
    }

    private static function isArranged(ContactListQuery $query): bool
    {
        return 'newest' !== $query->order || [] !== $query->temperatures() || $query->withoutOthersContacts;
    }

    private function searched(string $memberId, ContactListQuery $query): ContactPage
    {
        $page = new KeptContactPage();
        $this->searchContacts->__invoke(new SearchContacts(readerId: $memberId, query: $query->q, after: $query->after), $page);

        return $page->page;
    }

    private function arranged(string $memberId, ContactListQuery $query): ContactPage
    {
        $personIds = '' === $query->q ? null : $this->foundBy($memberId, $query->q);
        $after = $query->after;

        do {
            $arranged = new KeptArrangedContacts();
            $this->arrangeContacts->__invoke(new ArrangeContacts(
                memberId: $memberId,
                asOf: $this->clock->now(),
                order: $query->order,
                temperatures: $query->temperatures(),
                withoutOthersContacts: $query->withoutOthersContacts,
                after: $after,
                personIds: $personIds,
            ), $arranged);
            $cards = $this->cardsOf($memberId, $arranged->personIds);
            $after = $arranged->next;
        } while ([] === $cards && null !== $after);

        return new ContactPage($cards, $arranged->next, $this->intentsOf($memberId));
    }

    /**
     * @return list<string>
     */
    private function foundBy(string $memberId, string $text): array
    {
        $found = new KeptContactsFound();
        $this->whichContactsAreFoundBy->__invoke(new WhichContactsAreFoundBy($memberId, $text), $found);

        return $found->contactIds;
    }

    /**
     * @param list<string> $personIds
     *
     * @return list<PersonCard> in the order of the ids, without those PersonalData does not give back
     */
    private function cardsOf(string $memberId, array $personIds): array
    {
        $persons = new KeptPersons();
        $this->viewPersons->__invoke(new ViewPersons($memberId, $personIds), $persons);

        return array_values(array_filter(array_map(static fn (string $id): ?PersonCard => $persons->persons[$id] ?? null, $personIds)));
    }

    /**
     * @return list<string>
     */
    private function intentsOf(string $memberId): array
    {
        $intents = new KeptContactsIntents();
        $this->viewContactsIntents->__invoke(new ViewContactsIntents($memberId), $intents);

        return $intents->possibleIntents;
    }
}
