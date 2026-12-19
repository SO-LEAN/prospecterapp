<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Campaigns\Application\Tagging\SearchContactsByTags\SearchContactsByTags;
use Prospecter\Core\PersonalData\Application\Contact\CollectContact\CollectContact;
use Prospecter\Core\PersonalData\Application\Contact\ContactPage;
use Prospecter\Core\PersonalData\Application\Contact\ForgetContact\ForgetContact;
use Prospecter\Core\PersonalData\Application\Contact\ForgetContactLeftUnattached\ForgetContactLeftUnattached;
use Prospecter\Core\PersonalData\Application\Contact\ForgetContactLeftWithoutOrganization\ForgetContactLeftWithoutOrganization;
use Prospecter\Core\PersonalData\Application\Contact\SearchContacts\ByTemperature;
use Prospecter\Core\PersonalData\Application\Contact\SearchContacts\SearchContacts;
use Prospecter\Core\PersonalData\Application\Duplicate\DismissPossibleDuplicate\DismissPossibleDuplicate;
use Prospecter\Core\PersonalData\Application\Person\ChangeCivility\ChangeCivility;
use Prospecter\Core\PersonalData\Application\Person\ChangeJobTitle\ChangeJobTitle;
use Prospecter\Core\PersonalData\Application\Person\ChangePersonPicture\ChangePersonPicture;
use Prospecter\Core\PersonalData\Application\Person\ConsultPerson\ConsultPerson;
use Prospecter\Core\PersonalData\Application\Person\ConsultPersons\ConsultPersons;
use Prospecter\Core\PersonalData\Application\Person\RenamePerson\RenamePerson;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Application\PossibleDuplicate;
use Prospecter\Core\PersonalData\Contract\Event\ContactCollected;
use Prospecter\Core\PersonalData\Domain\Event\DuplicateSuspicionLifted;
use Prospecter\Core\PersonalData\Domain\Model\Civility;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\NewContact;
use Prospecter\Core\PersonalData\Domain\Model\OrganizationId as PersonalDataOrganizationId;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Link\Designated;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * The scenarios' persons, read and changed through PersonalData. A member sees them unmasked, masked, or not
 * at all.
 */
final class PersonalDataContext implements Context
{
    use SharesTheScenario;

    private ?PersonCard $consulted = null;
    private ?ContactPage $found = null;
    private ?int $foundInAll = null;
    private ?SearchContactsByTags $searchedByTags = null;
    private ?SearchContacts $searched = null;
    /** @var array<string, PersonCard>|null */
    private ?array $batch = null;

    #[Given(':name est membre de :account avec le profil :')]
    public function aColleague(string $name, string $account, TableNode $table): void
    {
        $member = $this->scenario->aMemberOf($name, $account, Role::User, Role::Prospector);
        $values = Vocabulary::values(Vocabulary::rows($table));
        $person = $this->application->persons->get($this->scenario->profileOf($member));
        $theColleague = $this->application->readers->readerFrom($member->id());
        $person->rename(Vocabulary::personName($values), by: $theColleague, at: $this->application->now());
        $contactDetails = Vocabulary::contactDetails($values);
        $this->scenario->giveTheProfileItsEmail($member->id(), $person, $contactDetails->email);
        $person->changeContactDetails($contactDetails, Vocabulary::personReferences($values), by: $theColleague, at: $this->application->now());
        $this->application->persons->save($person);
    }

    #[Given('le contact :name de :organization')]
    public function aContactWithoutContactDetails(string $name, string $organization): void
    {
        $this->aContactWith($name, $organization, new ContactDetails());
    }

    #[Given('le contact :name de :organization est aussi contact de :other')]
    public function aContactOfTwoOrganizations(string $name, string $organization, string $other): void
    {
        $this->aContactWithoutContactDetails($name, $organization);
        $this->theContactIsAlsoAContactOf($name, $other);
    }

    #[Given('le contact :name est aussi contact de :other')]
    public function theContactIsAlsoAContactOf(string $name, string $other): void
    {
        $prospect = $this->scenario->organizationNamed($other);
        $prospect->addContact($this->scenario->contactIdOf($name), by: $this->scenario->managerOf($prospect), at: $this->application->now());
        $this->application->organizations->save($prospect);
    }

    #[Given('le contact :name de :organization a l\'adresse e-mail :email')]
    public function aContactOf(string $name, string $organization, string $email): void
    {
        $this->aContactWith($name, $organization, new ContactDetails(new Email($email)));
    }

    #[Given('le contact :name de :organization a le téléphone :phoneNumber')]
    public function aContactWithThePhoneNumber(string $name, string $organization, string $phoneNumber): void
    {
        $this->aContactWith($name, $organization, new ContactDetails(phoneNumber: PhoneNumber::of($phoneNumber)));
    }

    #[Given('la fonction de :name est :jobTitle')]
    public function theJobTitleIs(string $name, string $jobTitle): void
    {
        $person = $this->scenario->personNamed($name);
        $person->changeJobTitle($jobTitle, by: $this->scenario->managerOfPersonalDataOf($person->accountId()), at: $this->application->now());
        $this->application->persons->save($person);
    }

    /**
     * Logs the link as it is, even when another contact has it too. This is how links were logged before they were
     * unique.
     */
    #[Given(':name a noté le lien :address')]
    public function aPersonWithTheLink(string $name, string $address): void
    {
        $person = $this->scenario->personNamed($name);
        $links = ExternalReferences::of([...$person->references()->all(), ExternalReference::designating($address, Designated::Person)]);
        $person->changeContactDetails($person->contactDetails(), $links, by: $this->scenario->managerOfPersonalDataOf($person->accountId()), at: $this->application->now());
        $this->application->persons->save($person);
    }

    #[Given(':name a la civilité :civility')]
    public function aPersonWithTheCivility(string $name, string $civility): void
    {
        $person = $this->scenario->personNamed($name);
        $person->changeCivility(Civility::from(Vocabulary::civility($civility)), by: $this->scenario->managerOfPersonalDataOf($person->accountId()), at: $this->application->now());
        $this->application->persons->save($person);
    }

    #[Given(':name a la photo :fileName')]
    public function aPersonWithThePicture(string $name, string $fileName): void
    {
        $this->scenario->iHaveAnImage($fileName, 1024);
        $person = $this->scenario->personNamed($name);
        $picture = new File($this->application->storage->add($this->scenario->upload($fileName)), 'jpg', 1024);
        $person->changePicture($picture, by: $this->scenario->managerOfPersonalDataOf($person->accountId()), at: $this->application->now());
        $this->application->persons->save($person);
    }

    private function aContactWith(string $name, string $organization, ContactDetails $contactDetails): void
    {
        [$firstName, $lastName] = array_pad(explode(' ', $name, 2), 2, null);
        $prospect = $this->scenario->organizationNamed($organization);
        $contact = Person::collectAsContact(
            $this->scenario->managerOfPersonalDataOf($prospect->accountId()),
            new NewContact(new PersonId($this->application->newIdentity()), new ContactCard(new PersonName($firstName, $lastName), $contactDetails), [new PersonalDataOrganizationId($prospect->id()->value)]),
            $this->application->now(),
        );
        $this->application->persons->save($contact);
        $prospect->addContact(new ContactId($contact->id()->value), by: $this->scenario->managerOf($prospect), at: $this->application->now());
        $this->application->organizations->save($prospect);
        $this->scenario->rememberPerson($name, $contact->id());
    }

    #[When('j\'enregistre le contact :name pour :organization :')]
    public function iCollectAContactFor(string $name, string $organization, TableNode $table): void
    {
        $this->collect($name, [$this->scenario->idOf($organization)], $table);
    }

    #[When('j\'enregistre le contact :name sans organisation :')]
    public function iCollectAContactAlone(string $name, TableNode $table): void
    {
        $this->collect($name, [], $table);
    }

    /**
     * The name is written between quotes, because a table would lose the spaces at its cells' ends.
     */
    #[When('j\'enregistre le contact :name pour :organization en le nommant :firstName :lastName')]
    public function iCollectAContactNamed(string $name, string $organization, string $firstName, string $lastName): void
    {
        $id = $this->application->newIdentity();
        $this->application->dispatch(new CollectContact($this->application->signedIn(), $id, $firstName, $lastName, Vocabulary::civility(null), jobTitle: null, email: null, phoneNumber: null, language: null, links: [], organizationIds: [$this->scenario->idOf($organization)], executedAt: $this->application->now()));
        $this->scenario->rememberPerson($name, new PersonId($id));
    }

    #[Given('l\'IA a enregistré le contact :name pour :organization')]
    public function theAICollectedAContact(string $name, string $organization): void
    {
        [$firstName, $lastName] = explode(' ', $name, 2);
        $id = $this->application->newIdentity();
        $this->application->dispatch(new CollectContact($this->application->signedIn(), $id, $firstName, $lastName, Vocabulary::civility(null), jobTitle: null, email: null, phoneNumber: null, language: null, links: [], organizationIds: [$this->scenario->idOf($organization)], executedAt: $this->application->now(), byAnAI: true));
        $this->scenario->rememberPerson($name, new PersonId($id));
    }

    #[When('je renomme le contact :name en :firstName :lastName')]
    public function iRenameTheContact(string $name, string $firstName, string $lastName): void
    {
        $this->application->dispatch(new RenamePerson($this->application->signedIn(), $this->scenario->personIdOf($name), $firstName, $lastName, $this->application->now()));
    }

    #[Then('le contact :name s\'appelle :firstName :lastName')]
    public function theContactIsCalled(string $name, string $firstName, string $lastName): void
    {
        Expect::same([$firstName, $lastName], $this->nameOf($name));
    }

    #[Then('le contact :name n\'a pas de prénom et s\'appelle :lastName')]
    public function theContactHasNoFirstNameAndIsCalled(string $name, string $lastName): void
    {
        Expect::same([null, $lastName], $this->nameOf($name));
    }

    /**
     * @return array{?string, ?string}
     */
    private function nameOf(string $name): array
    {
        $name = $this->scenario->personNamed($name)->name();

        return [$name->firstName, $name->lastName];
    }

    /**
     * The worker may deliver the event once more. A client may also have attached the contact in the meantime (ADR
     * 0177).
     */
    #[When('la collecte de :name est délivrée une fois de plus')]
    public function theCollectionIsDeliveredAgain(string $name): void
    {
        $personId = $this->scenario->personIdOf($name);
        $collected = array_filter($this->application->events->published(ContactCollected::class), static fn (ContactCollected $event): bool => $event->personId === $personId);
        $this->application->publishAgain(Expect::present(array_last($collected), sprintf('%s was not collected', $name)));
    }

    #[When('la réaction aux contacts laissés sans organisation efface :name')]
    public function theReactionToTheContactsLeftAloneForgets(string $name): void
    {
        $this->forgetLeftAlone($this->scenario->personIdOf($name));
    }

    #[When('la réaction aux contacts laissés sans organisation efface un contact effacé depuis')]
    public function theReactionToTheContactsLeftAloneForgetsAContactErasedSince(): void
    {
        $this->forgetLeftAlone($this->application->newIdentity());
    }

    #[When('la réaction à l\'effacement sans rattachement oublie un contact effacé depuis')]
    public function theReactionToTheErasureWithoutAttachmentForgetsAContactErasedSince(): void
    {
        $this->application->dispatch(new ForgetContactLeftUnattached($this->application->signedIn(), $this->application->newIdentity(), $this->application->now()));
    }

    private function forgetLeftAlone(string $contact): void
    {
        $this->application->dispatch(new ForgetContactLeftWithoutOrganization($this->application->signedIn(), $contact, $this->application->now()));
    }

    #[Then('aucun rattachement de contact collecté n\'a échoué')]
    public function noAttachmentOfACollectedContactFailed(): void
    {
        Expect::same([], array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $this->application->events->failuresOf(ContactCollected::class)));
    }

    #[When('je liste mes contacts')]
    public function iListMyContacts(): void
    {
        $this->found = $this->application->searchContacts(new SearchContacts($this->application->signedIn()));
    }

    #[When('je liste mes contacts sans ceux des autres membres')]
    public function iListMyContactsWithoutThoseOfOthers(): void
    {
        $this->found = $this->application->searchContacts(new SearchContacts($this->application->signedIn(), withoutOthersContacts: true));
    }

    #[When('je liste mes contacts par tranches de :max sans ceux des autres membres')]
    public function iListMyContactsBySlicesWithoutThoseOfOthers(int $max): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), max: $max, withoutOthersContacts: true));
    }

    #[When('je cherche :text dans mes contacts')]
    public function iSearchMyContacts(string $text): void
    {
        $this->found = $this->application->searchContacts(new SearchContacts($this->application->signedIn(), query: $text));
    }

    #[When('je cherche :text dans mes contacts sans ceux des autres membres')]
    public function iSearchMyContactsWithoutThoseOfOthers(string $text): void
    {
        $this->found = $this->application->searchContacts(new SearchContacts($this->application->signedIn(), query: $text, withoutOthersContacts: true));
    }

    #[When('/^je liste mes contacts de température (?<temperatures>« .+ »)$/')]
    public function iListMyContactsWithTheTemperatures(string $temperatures): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), byTemperature: $this->byTemperature(temperatures: self::temperatures($temperatures))));
    }

    #[When('/^je liste mes contacts de température (?<temperatures>« .+ ») par tranches de (?<max>\\d+)$/')]
    public function iListMyContactsWithTheTemperaturesBySlicesOf(string $temperatures, string $max): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), max: (int) $max, byTemperature: $this->byTemperature(temperatures: self::temperatures($temperatures))));
    }

    #[When('/^je cherche "(?<text>[^"]+)" parmi mes contacts de température (?<temperatures>« .+ »)$/')]
    public function iSearchAmongMyContactsWithTheTemperatures(string $text, string $temperatures): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), query: $text, byTemperature: $this->byTemperature(temperatures: self::temperatures($temperatures))));
    }

    #[When('je liste mes contacts du plus froid au plus chaud')]
    public function iListMyContactsFromTheColdest(): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), byTemperature: $this->byTemperature('coldest')));
    }

    #[When('je liste mes contacts du plus froid au plus chaud sans ceux des autres membres')]
    public function iListMyContactsFromTheColdestWithoutThoseOfOthers(): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), withoutOthersContacts: true, byTemperature: $this->byTemperature('coldest')));
    }

    #[When('je liste mes contacts du plus froid au plus chaud par tranches de :max')]
    public function iListMyContactsFromTheColdestBySlicesOf(int $max): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), max: $max, byTemperature: $this->byTemperature('coldest')));
    }

    #[When('je liste mes contacts du plus chaud au plus froid')]
    public function iListMyContactsFromTheWarmest(): void
    {
        $this->search(new SearchContacts($this->application->signedIn(), byTemperature: $this->byTemperature('warmest')));
    }

    /**
     * @param list<string> $temperatures
     */
    private function byTemperature(string $order = 'newest', array $temperatures = []): ByTemperature
    {
        return new ByTemperature($this->application->now(), $order, $temperatures);
    }

    /**
     * @return list<string>
     */
    private static function temperatures(string $labels): array
    {
        preg_match_all('/« ([^»]+) »/u', $labels, $matches);

        return array_map(Vocabulary::temperature(...), $matches[1]);
    }

    /**
     * Composes the two contexts as the API does. Campaigns finds the contacts that carry the tags, and PersonalData
     * reads them.
     */
    #[When('je cherche mes contacts tagués :tags')]
    public function iSearchMyContactsTagged(string $tags): void
    {
        $this->searchByTags(new SearchContactsByTags($this->application->signedIn(), explode(' ', $tags)));
    }

    #[When('je cherche mes contacts tagués :tags par tranches de :max')]
    public function iSearchMyContactsTaggedBySlicesOf(string $tags, int $max): void
    {
        $this->searchByTags(new SearchContactsByTags($this->application->signedIn(), explode(' ', $tags), max: $max));
    }

    #[When('je demande la tranche suivante')]
    public function iAskTheNextSlice(): void
    {
        if (null !== $this->searched) {
            $this->search(new SearchContacts($this->searched->readerId, $this->searched->query, Expect::present($this->found?->next, 'A next slice was expected'), $this->searched->max, $this->searched->withoutOthersContacts, $this->searched->byTemperature));

            return;
        }

        $searched = Expect::present($this->searchedByTags, 'A search by tags was expected');
        $next = Expect::present($this->found?->next, 'A next slice was expected');
        $this->searchByTags(new SearchContactsByTags($searched->memberId, $searched->tags, $next, $searched->max));
    }

    #[Then('c\'est la dernière tranche')]
    public function itIsTheLastSlice(): void
    {
        Expect::that(null !== $this->found && null === $this->found->next, 'The last slice was expected');
    }

    private function search(SearchContacts $query): void
    {
        $this->searched = $query;
        $this->found = $this->application->searchContacts($query);
    }

    private function searchByTags(SearchContactsByTags $query): void
    {
        $this->searchedByTags = $query;
        $page = $this->application->searchContactsByTags($query);
        $this->found = null;
        $this->foundInAll = $page?->found;

        if (null !== $page) {
            $read = $this->application->consultPersons(new ConsultPersons($this->application->signedIn(), $page->contactIds)) ?? [];
            $this->found = new ContactPage(array_values(array_filter(array_map(static fn (string $id): ?PersonCard => $read[$id] ?? null, $page->contactIds))), $page->next, []);
        }
    }

    #[When('je change la fonction de :name : :jobTitle')]
    public function iChangeTheJobTitle(string $name, string $jobTitle): void
    {
        $this->application->dispatch(new ChangeJobTitle($this->application->signedIn(), $this->scenario->personIdOf($name), $jobTitle, $this->application->now()));
    }

    #[When('je change la photo de :name avec :fileName')]
    public function iChangeThePicture(string $name, string $fileName): void
    {
        $this->application->dispatch(new ChangePersonPicture($this->application->signedIn(), $this->scenario->personIdOf($name), $this->scenario->upload($fileName), $this->application->now()));
    }

    #[When('je change la civilité de :name en :civility')]
    public function iChangeTheCivility(string $name, string $civility): void
    {
        $this->application->dispatch(new ChangeCivility($this->application->signedIn(), $this->scenario->personIdOf($name), Vocabulary::civility($civility), $this->application->now()));
    }

    #[When('je retire la civilité de :name')]
    public function iRemoveTheCivility(string $name): void
    {
        $this->application->dispatch(new ChangeCivility($this->application->signedIn(), $this->scenario->personIdOf($name), Vocabulary::civility('inconnue'), $this->application->now()));
    }

    #[When('j\'efface les contacts :one et :other')]
    public function iForgetBoth(string $one, string $other): void
    {
        $this->iForget($one);
        $this->iForget($other);
    }

    #[When('j\'efface la fiche de :name')]
    #[When('j\'efface le contact :name')]
    #[Given('j\'ai effacé le contact :name')]
    public function iForget(string $name): void
    {
        $this->application->dispatch(new ForgetContact($this->application->signedIn(), $this->scenario->personIdOf($name), $this->application->now()));
    }

    #[When('je consulte la fiche de :name')]
    public function iConsultThePersonOf(string $name): void
    {
        $this->consulted = $this->application->consultPerson(new ConsultPerson($this->application->signedIn(), $this->scenario->personIdOf($name)));
    }

    #[When('/^je consulte ensemble les fiches de (?<names>.+)$/')]
    public function iConsultThePersonsOf(string $names): void
    {
        $ids = array_map($this->scenario->personIdOf(...), Vocabulary::split('/, | et /', $names));
        $this->batch = $this->application->consultPersons(new ConsultPersons($this->application->signedIn(), $ids));
    }

    #[When('je change le nom de :name :')]
    public function iRename(string $name, TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->application->dispatch(new RenamePerson($this->application->signedIn(), $this->scenario->personIdOf($name), $values['prénom'], $values['nom'], $this->application->now()));
    }

    /**
     * Flags both contacts, as the reaction does.
     */
    #[Given('le contact :name a été signalé comme doublon possible de :other')]
    public function theContactWasSuspected(string $name, string $other): void
    {
        $contact = $this->scenario->personNamed($name);
        $duplicate = $this->scenario->personNamed($other);
        $by = $this->scenario->managerOfPersonalDataOf($contact->accountId())->id;
        $contact->suspectDuplicateOf($duplicate->id(), by: $by, at: $this->application->now());
        $duplicate->suspectDuplicateOf($contact->id(), by: $by, at: $this->application->now());
        $this->application->persons->save($contact);
        $this->application->persons->save($duplicate);
    }

    #[Given('j\'ai dit que le contact :name n\'est pas un doublon de :other')]
    #[When('je dis que le contact :name n\'est pas un doublon de :other')]
    public function iDismissTheSuspicion(string $name, string $other): void
    {
        $this->application->dispatch(new DismissPossibleDuplicate($this->application->signedIn(), $this->scenario->personIdOf($name), $this->scenario->personIdOf($other), $this->application->now()));
    }

    #[Then('aucune levée de soupçon de contact n\'a échoué')]
    public function noLiftingOfASuspicionOfContactFailed(): void
    {
        Expect::same([], array_map(static fn (\Throwable $failure): string => $failure->getMessage(), $this->application->events->failuresOf(DuplicateSuspicionLifted::class)));
    }

    #[Then('le contact :name est signalé comme doublon possible de :other')]
    public function theContactIsSuspected(string $name, string $other): void
    {
        Expect::same([$other], $this->possibleDuplicatesOf($name));
    }

    #[Then('le contact :name n\'est pas signalé')]
    public function theContactIsNotSuspected(string $name): void
    {
        Expect::same([], $this->possibleDuplicatesOf($name));
    }

    /**
     * The signed-in member reads them on the contact's card.
     *
     * @return list<string>
     */
    private function possibleDuplicatesOf(string $name): array
    {
        $card = $this->application->consultPerson(new ConsultPerson($this->application->signedIn(), $this->scenario->personIdOf($name)));
        $card = Expect::present($card, sprintf('The card of %s was expected', $name));

        return array_map(static fn (PossibleDuplicate $duplicate): string => trim(sprintf('%s %s', $duplicate->firstName, $duplicate->lastName)), $card->possibleDuplicates);
    }

    #[Then('je vois la fiche :')]
    public function iSeeThePerson(TableNode $table): void
    {
        $consulted = Expect::present($this->consulted, sprintf('The person was expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::describes(Vocabulary::rows($table), $this->describe($consulted));
    }

    #[Then('je vois la fiche de :name avec :')]
    public function iSeeThePersonOf(string $name, TableNode $table): void
    {
        $this->iConsultThePersonOf($name);
        $this->iSeeThePerson($table);
    }

    #[Then('ses liens sont masqués')]
    public function theLinksAreMasked(): void
    {
        $consulted = Expect::present($this->consulted, 'The person was expected');
        Expect::that($consulted->masked, 'The person was expected masked');
        Expect::same('***', Vocabulary::describeLinks($consulted->links));
    }

    #[Then('sa civilité n\'est pas renseignée')]
    public function theCivilityIsNotNoted(): void
    {
        $consulted = Expect::present($this->consulted, sprintf('The person was expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same(Vocabulary::civility('inconnue'), $consulted->civility);
    }

    #[Then('je vois les fiches :')]
    public function iSeeThePersons(TableNode $table): void
    {
        $batch = Expect::present($this->batch, sprintf('The persons were expected, got: %s', $this->application->refusal()?->getMessage()));
        $columns = array_flip(array_keys($table->getColumnsHash()[0] ?? []));
        $seen = array_map(fn (PersonCard $person): array => array_intersect_key($this->describe($person), $columns), array_values($batch));
        usort($seen, static fn (array $a, array $b): int => strcmp((string) reset($a), (string) reset($b)));

        Expect::same($table->getColumnsHash(), $seen);
    }

    #[Then('la liste des contacts affiche :')]
    public function theListOfContactsShows(TableNode $table): void
    {
        $found = Expect::present($this->found, sprintf('Contacts were expected, got: %s', $this->application->refusal()?->getMessage()));
        $columns = array_flip(array_keys($table->getColumnsHash()[0] ?? []));
        $shown = array_map(fn (PersonCard $contact): array => array_intersect_key($this->describe($contact), $columns), $found->contacts);

        Expect::same($table->getColumnsHash(), $shown);
    }

    #[Then('la liste des contacts est vide')]
    public function theListOfContactsIsEmpty(): void
    {
        $found = Expect::present($this->found, sprintf('Contacts were expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same([], $found->contacts);
    }

    #[Then(':name n\'est pas dans la liste')]
    public function isNotInTheList(string $name): void
    {
        $found = Expect::present($this->found, sprintf('Contacts were expected, got: %s', $this->application->refusal()?->getMessage()));
        $absent = $this->scenario->personIdOf($name);
        Expect::that(!array_any($found->contacts, static fn (PersonCard $contact): bool => $contact->id === $absent), sprintf('%s is in the list', $name));
    }

    #[Then(':count contact(s) est/sont trouvé(s)')]
    public function contactsAreFound(int $count): void
    {
        Expect::same($count, $this->foundInAll);
    }

    #[Then('je peux sur mes contacts :')]
    public function iMayOnMyContacts(TableNode $table): void
    {
        $found = Expect::present($this->found, 'Contacts were expected');
        Expect::same($table->getColumn(0), Vocabulary::describeIntents($found->possibleIntents));
    }

    #[Then('je ne peux rien faire sur mes contacts')]
    public function iMayDoNothingOnMyContacts(): void
    {
        $found = Expect::present($this->found, 'Contacts were expected');
        Expect::same([], $found->possibleIntents);
    }

    #[Then('je peux sur sa fiche :')]
    public function iMayOnThePerson(TableNode $table): void
    {
        $consulted = Expect::present($this->consulted, 'The person was expected');
        Expect::same($table->getColumn(0), Vocabulary::describeIntents($consulted->possibleIntents));
    }

    #[Then('je ne peux pas sur sa fiche :intent')]
    public function iMayNotOnThePerson(string $intent): void
    {
        $consulted = Expect::present($this->consulted, 'The person was expected');
        Expect::that(!in_array($intent, Vocabulary::describeIntents($consulted->possibleIntents), true), sprintf('"%s" was not expected', $intent));
    }

    /**
     * @param list<string> $organizationIds
     */
    private function collect(string $name, array $organizationIds, TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $id = $this->application->newIdentity();
        $this->application->dispatch(new CollectContact($this->application->signedIn(), $id, $values['prénom'], $values['nom'], Vocabulary::civility($values['Civilité']), $values['fonction'], $values['e-mail'], $values['téléphone'], $values['langue'], Vocabulary::links($values), $organizationIds, $this->application->now()));

        if (null === $this->application->refusal()) {
            $this->scenario->rememberPerson($name, new PersonId($id));
        }
    }

    /**
     * @return array<string, string>
     */
    private function describe(PersonCard $person): array
    {
        return [
            'Civilité' => Vocabulary::describeCivility($person->civility),
            'prénom' => (string) $person->firstName,
            'nom' => (string) $person->lastName,
            'fonction' => (string) $person->jobTitle,
            'e-mail' => (string) $person->email,
            'téléphone' => (string) $person->phoneNumber,
            'liens' => Vocabulary::describeLinks($person->links),
            'photo' => null === $person->picture ? 'aucune' : basename($person->picture->url),
            'masquée' => Vocabulary::describeYesOrNo($person->masked),
            'modifiée le' => Vocabulary::describeMoment($person->modifiedAt),
            'badge' => Vocabulary::describeBadge($person->createdByAnAI),
        ];
    }
}
