<?php

declare(strict_types=1);

namespace App\PersonalData\Persistence;

use App\Shared\Persistence\Revision;
use App\Shared\Persistence\SearchIndexes;
use App\Shared\Persistence\Table;
use App\Shared\Persistence\Write;
use App\Shared\Typed;
use Prospecter\Core\PersonalData\Domain\Exception\ReferenceTakenMeanwhile;
use Prospecter\Core\PersonalData\Domain\Exception\UnknownPerson;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonResemblanceKey;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoPersonRepository implements PersonRepository
{
    private const string EMAIL = PersonalDataKeys::EMAIL;
    private const string REFERENCE = PersonalDataKeys::REFERENCE;
    private const string FORMER_LINKEDIN = 'LINKEDIN';
    private const string RESEMBLANCE_KEY = 'resemblanceKey';

    public function __construct(#[Target] private Table $personalDataTable)
    {
    }

    public function get(PersonId $id): Person
    {
        $item = $this->personalDataTable->item(PersonalDataKeys::person($id->value), PersonalDataKeys::PERSON) ?? throw UnknownPerson::identifiedBy($id);

        return PersonDocument::person($item['person']);
    }

    /**
     * @param list<PersonId> $ids
     */
    public function ofIds(array $ids): array
    {
        return $this->personsOf($this->personalDataTable->items(array_map(static fn (PersonId $id): array => [PersonalDataKeys::person($id->value), PersonalDataKeys::PERSON], $ids)));
    }

    public function remove(Person $person): void
    {
        $email = $person->contactDetails()->email?->value;

        $this->personalDataTable->transact([
            $this->personalDataTable->deletingRevised(PersonalDataKeys::person($person->id()->value), PersonalDataKeys::PERSON),
            ...(null === $person->searchKeys()->firstName ? [] : [$this->deletingTheFirstName($person)]),
            ...(null === $email ? [] : [$this->personalDataTable->deleting(self::emailKey($person->accountId(), $person->purpose(), $email), self::EMAIL)]),
            ...$this->releasing($person, $person->referencesHeld()),
            ...$this->resemblanceLinkChanged($person, null, $person->resemblanceKey()?->value),
        ]);
    }

    public function resembling(AccountId $accountId, PersonResemblanceKey $key, PersonId $except): array
    {
        $links = $this->personalDataTable->query(PersonalDataKeys::ofResemblance($accountId->value, $key->value));
        $resembling = array_map(static fn (array $link): PersonId => new PersonId(Typed::string($link['personId'])), $links);

        return array_values(array_filter($resembling, static fn (PersonId $id): bool => !$id->equals($except)));
    }

    public function isEmailUsed(AccountId $accountId, Purpose $purpose, Email $email, PersonId $except): bool
    {
        $holder = $this->personalDataTable->item(self::emailKey($accountId, $purpose, $email->value), self::EMAIL);

        return null !== $holder && Typed::string($holder['ownerId']) !== $except->value;
    }

    public function contactWithEmail(AccountId $accountId, Email $email): ?Person
    {
        $holder = Typed::stringOrNull($this->personalDataTable->item(self::emailKey($accountId, Purpose::Prospecting, $email->value), self::EMAIL)['ownerId'] ?? null);

        return null === $holder ? null : $this->get(new PersonId($holder));
    }

    public function contactHoldingReference(AccountId $accountId, ExternalReference $reference, PersonId $except): ?Person
    {
        $holder = Typed::stringOrNull($this->personalDataTable->item(self::referenceKey($accountId, $reference), self::REFERENCE)['ownerId'] ?? null);

        return null === $holder || $holder === $except->value ? null : $this->get(new PersonId($holder));
    }

    public function save(Person $person): void
    {
        $document = PersonDocument::of($person);
        $stored = $this->personalDataTable->item(PersonalDataKeys::person($person->id()->value), PersonalDataKeys::PERSON);
        $storedEmail = Typed::stringOrNull($stored['email'] ?? null);
        $storedPerson = null === $stored ? null : PersonDocument::person($stored['person']);
        $email = self::emailOf($document);
        $id = self::idOf($document);
        $writes = [
            $this->personalDataTable->revising($this->itemOf($person, $document, Revision::after($stored))),
            ...$this->firstNameWrites($person, $storedPerson),
        ];

        if ($email !== $storedEmail && null !== $email) {
            $writes[] = $this->personalDataTable->putting(['PK' => self::emailKey($person->accountId(), $person->purpose(), $email), 'SK' => self::EMAIL, 'ownerId' => $id], 'attribute_not_exists(PK) OR ownerId = :owner', [':owner' => $id], EmailAlreadyUsed::byAnother(...));
        }

        if ($email !== $storedEmail && null !== $storedEmail) {
            $writes[] = $this->personalDataTable->deleting(self::emailKey($person->accountId(), $person->purpose(), $storedEmail), self::EMAIL);
        }

        $this->personalDataTable->transact([...$writes, ...$this->referenceWrites($person, $storedPerson), ...$this->resemblanceLinkChanged($person, $person->resemblanceKey()?->value, Typed::stringOrNull($stored[self::RESEMBLANCE_KEY] ?? null))]);
    }

    /**
     * @return list<Write>
     */
    private function referenceWrites(Person $person, ?Person $stored): array
    {
        if (!self::isAContact($person)) {
            return [];
        }
        $taken = array_filter($person->referencesHeld(), static fn (ExternalReference $reference): bool => !($stored?->holdsReference($reference) ?? false));
        $dropped = array_filter($stored?->referencesHeld() ?? [], static fn (ExternalReference $reference): bool => !$person->holdsReference($reference));

        return [...array_values(array_map(fn (ExternalReference $reference): Write => $this->reserving($person, $reference), $taken)), ...$this->releasing($person, array_values($dropped))];
    }

    private function reserving(Person $person, ExternalReference $reference): Write
    {
        return $this->personalDataTable->putting(
            ['PK' => self::referenceKey($person->accountId(), $reference), 'SK' => self::REFERENCE, 'ownerId' => $person->id()->value],
            'attribute_not_exists(PK) OR ownerId = :owner',
            [':owner' => $person->id()->value],
            ReferenceTakenMeanwhile::byAnother(...),
        );
    }

    /**
     * A reservation that another contact holds stays theirs. That contact is a duplicate logged before links were
     * unique (ADR 0159).
     *
     * @param list<ExternalReference> $references
     *
     * @return list<Write>
     */
    private function releasing(Person $person, array $references): array
    {
        $reservations = $this->personalDataTable->items(array_map(static fn (ExternalReference $reference): array => [self::referenceKey($person->accountId(), $reference), self::REFERENCE], $references));
        $own = array_filter($reservations, static fn (array $reservation): bool => $reservation['ownerId'] === $person->id()->value);

        return array_values(array_map(fn (array $reservation): Write => $this->personalDataTable->deleting(Typed::string($reservation['PK']), self::REFERENCE, 'ownerId = :owner', [':owner' => $person->id()->value]), $own));
    }

    public function writeTheKeysAgain(): int
    {
        $stored = array_values(array_filter($this->personalDataTable->scan(PersonalDataKeys::PERSON.'#'), static fn (array $item): bool => PersonalDataKeys::PERSON === $item['SK']));
        $items = array_map(static fn (array $item): array => ['person' => PersonDocument::recognizedAgain(Typed::document($item['person']))] + $item, $stored);
        $persons = array_map(static fn (array $item): Person => PersonDocument::person($item['person']), $items);
        $reservations = $this->referenceReservationsOf($persons);
        $this->personalDataTable->batch(
            [
                ...array_map(fn (Person $person, array $item): array => $this->itemOf($person, $item['person'], Revision::of($item)), $persons, $items),
                ...array_filter(array_map($this->firstNameItemOf(...), $persons)),
                ...$reservations,
                ...self::resemblanceLinksOf($persons),
            ],
            array_map(static fn (array $former): array => [Typed::string($former['PK']), Typed::string($former['SK'])], [...$this->personalDataTable->scan('TOKEN'), ...$this->personalDataTable->scan(self::FORMER_LINKEDIN.'#'), ...$this->referencesNoLongerHeld($reservations)]),
        );

        return count($items);
    }

    /**
     * @param list<array<string, string>> $reservations
     *
     * @return list<array<string, mixed>>
     */
    private function referencesNoLongerHeld(array $reservations): array
    {
        $held = array_column($reservations, 'PK');

        return array_values(array_filter($this->personalDataTable->scan(self::REFERENCE.'#'), static fn (array $reservation): bool => !in_array($reservation['PK'], $held, true)));
    }

    /**
     * Two contacts logged before links were unique may hold the same link. Its reservation goes to the oldest of them,
     * the first id in order (UUID v7, ADR 0159).
     *
     * @param list<Person> $persons
     *
     * @return list<array<string, string>>
     */
    private function referenceReservationsOf(array $persons): array
    {
        $contacts = array_filter($persons, self::isAContact(...));
        usort($contacts, static fn (Person $one, Person $other): int => strcmp($one->id()->value, $other->id()->value));
        $reservations = [];

        foreach ($contacts as $contact) {
            foreach ($contact->referencesHeld() as $reference) {
                $key = self::referenceKey($contact->accountId(), $reference);
                $reservations[$key] ??= ['PK' => $key, 'SK' => self::REFERENCE, 'ownerId' => $contact->id()->value];
            }
        }

        return array_values($reservations);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, ...<string, mixed>}
     */
    private function itemOf(Person $person, array $document, int $revision): array
    {
        $id = self::idOf($document);

        return [
            'PK' => PersonalDataKeys::person($id),
            'SK' => PersonalDataKeys::PERSON,
            'GSI1PK' => PersonalDataKeys::listOf(new AccountId(Typed::string($document['accountId'])), Purpose::from(Typed::string($document['purpose']))),
            'GSI1SK' => $id,
            'email' => self::emailOf($document),
            self::RESEMBLANCE_KEY => $person->resemblanceKey()?->value,
            Revision::ATTRIBUTE => $revision,
            'person' => $document,
            ...SearchIndexes::of(PersonalDataKeys::scopeOf($person->accountId(), $person->purpose()), $person->searchKeys(), $person->contactDetails()->phoneNumber),
        ];
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function idOf(array $document): string
    {
        return Typed::string($document['id']);
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function emailOf(array $document): ?string
    {
        return Typed::stringOrNull(Typed::document($document['contactDetails'])['email'] ?? null);
    }

    /**
     * @return list<Write>
     */
    private function firstNameWrites(Person $person, ?Person $stored): array
    {
        $item = $this->firstNameItemOf($person);

        if (null !== $item) {
            return [$this->personalDataTable->putting($item)];
        }

        return null === $stored?->searchKeys()->firstName ? [] : [$this->deletingTheFirstName($person)];
    }

    /**
     * @return list<Write>
     */
    private function resemblanceLinkChanged(Person $person, ?string $key, ?string $storedKey): array
    {
        if ($key === $storedKey) {
            return [];
        }

        return [
            ...(null === $key ? [] : [$this->personalDataTable->putting(self::resemblanceLink($person->accountId()->value, $key, $person->id()->value))]),
            ...(null === $storedKey ? [] : [$this->personalDataTable->deleting(PersonalDataKeys::ofResemblance($person->accountId()->value, $storedKey), PersonalDataKeys::person($person->id()->value))]),
        ];
    }

    /**
     * @param list<Person> $persons
     *
     * @return list<array<string, string>>
     */
    private static function resemblanceLinksOf(array $persons): array
    {
        $resembling = array_values(array_filter($persons, static fn (Person $person): bool => null !== $person->resemblanceKey()));

        return array_map(static fn (Person $contact): array => self::resemblanceLink($contact->accountId()->value, (string) $contact->resemblanceKey(), $contact->id()->value), $resembling);
    }

    /**
     * @return array{PK: string, SK: string, personId: string}
     */
    private static function resemblanceLink(string $accountId, string $key, string $personId): array
    {
        return ['PK' => PersonalDataKeys::ofResemblance($accountId, $key), 'SK' => PersonalDataKeys::person($personId), 'personId' => $personId];
    }

    private function deletingTheFirstName(Person $person): Write
    {
        return $this->personalDataTable->deleting(PersonalDataKeys::person($person->id()->value), PersonalDataKeys::FIRST_NAME);
    }

    /**
     * @return array{PK: string, SK: string, ...<string, mixed>}|null
     */
    private function firstNameItemOf(Person $person): ?array
    {
        $firstName = $person->searchKeys()->firstName;

        return null === $firstName ? null : SearchIndexes::inTheNames(PersonalDataKeys::scopeOf($person->accountId(), $person->purpose()), $firstName) + [
            'PK' => PersonalDataKeys::person($person->id()->value),
            'SK' => PersonalDataKeys::FIRST_NAME,
        ];
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<Person>
     */
    private function personsOf(array $items): array
    {
        return array_map(static fn (array $item): Person => PersonDocument::person($item['person']), $items);
    }

    private static function emailKey(AccountId $accountId, Purpose $purpose, string $email): string
    {
        return PersonalDataKeys::email($accountId, $purpose, $email);
    }

    private static function isAContact(Person $person): bool
    {
        return $person->isAContactOf($person->accountId());
    }

    private static function referenceKey(AccountId $accountId, ExternalReference $reference): string
    {
        return PersonalDataKeys::reference($accountId, $reference);
    }
}
