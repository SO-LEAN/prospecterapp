<?php

declare(strict_types=1);

namespace Tests\App\PersonalData;

use App\PersonalData\Persistence\DynamoPersonRepository;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\PersonalData\Application\Port\ContactPageRetriever;
use Prospecter\Core\PersonalData\Application\Port\MemberPresentationRetriever;
use Prospecter\Core\PersonalData\Application\Port\PersonCardRetriever;
use Prospecter\Core\PersonalData\Application\Profile\MemberPresentation;
use Prospecter\Core\PersonalData\Domain\Exception\UnknownPerson;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\ContactsIntent;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonIntent;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;
use Tests\App\Base\ApiTestCase;

/**
 * The cards of the persons and the pages of contacts, read from the items the repository writes without
 * restoring the persons, as the reader may read them (ADR 0031, 0088).
 */
class DynamoPersonalDataRetrieversTest extends ApiTestCase
{
    private AccountId $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
    }

    public function testAMemberWithTheRightReadsAContactInClearAndMayDoEverything(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');

        $card = $this->cardOf($ada, $this->readerWithTheRight());

        $this->assertSame([false, 'Ada', 'Lovelace', 'ada@lovelace.test', '+33 3 88 00 00 00'], [$card->masked, $card->firstName, $card->lastName, $card->email, $card->phoneNumber]);
        $this->assertNotNull($card->picture);
        $this->assertSame(self::names(PersonIntent::cases()), $card->possibleIntents);
    }

    public function testAPossibleDuplicateForgottenMeanwhileIsNoLongerNamed(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');
        $duplicate = $this->aContactWithoutAnEmail('ada', 'LOVELACE');
        $duplicate->suspectDuplicateOf($ada->id(), by: new MemberId(self::newIdentity()), at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->persons()->save($duplicate);

        $this->persons()->remove($ada);

        $this->assertSame([], $this->cardOf($duplicate, $this->readerWithTheRight())->possibleDuplicates);
    }

    public function testAMemberWithoutTheRightReadsTheNameOfAContactTheRestMaskedAndMayDoNothing(): void
    {
        $card = $this->cardOf($this->aContact('Ada', 'Lovelace'), $this->readerWithoutTheRight());

        $this->assertTrue($card->masked);
        $this->assertSame(['Ada', 'Lovelace'], [$card->firstName, $card->lastName]);
        $this->assertNotSame('ada@lovelace.test', $card->email);
        $this->assertNotSame('+33 3 88 00 00 00', $card->phoneNumber);
        $this->assertNull($card->picture);
        $this->assertSame([], $card->possibleIntents);
    }

    public function testThePersonReadsThemselfInClearAndChangesTheirDataButIsNotForgotten(): void
    {
        $me = Person::collect(new Gesture($this->account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new PersonId(self::newIdentity()), Purpose::Membership, new ContactCard(new PersonName('Grace', 'Hopper')));
        $this->persons()->save($me);

        $card = $this->cardOf($me, new Reader(new MemberId(self::newIdentity()), $this->account, $me->id(), false));

        $this->assertSame([false, 'Hopper'], [$card->masked, $card->lastName]);
        $this->assertSame(self::names([PersonIntent::Rename, PersonIntent::ChangeJobTitle, PersonIntent::ChangeContactDetails, PersonIntent::ChangePicture]), $card->possibleIntents);
    }

    public function testAPersonIsReadWithTheirNameAndPictureInClearAndTheirPurpose(): void
    {
        $me = Person::collect(new Gesture($this->account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new PersonId(self::newIdentity()), Purpose::Membership, new ContactCard(new PersonName('Grace', 'Hopper')));
        $me->changePicture(new File('https://static.test/grace.png', 'png', 1024), new Reader(new MemberId(self::newIdentity()), $this->account, $me->id(), false), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->persons()->save($me);
        $ada = $this->aContact('Ada', 'Lovelace');

        $presented = self::service(MemberPresentationRetriever::class)->ofIds([$me->id(), $ada->id(), new PersonId(self::newIdentity())]);

        $this->assertEqualsCanonicalizing([
            [$me->id()->value, 'Grace', 'Hopper', 'https://static.test/grace.png', 'membership'],
            [$ada->id()->value, 'Ada', 'Lovelace', 'https://static.test/Lovelace.png', 'prospecting'],
        ], array_map(static fn (MemberPresentation $person): array => [$person->personId, $person->firstName, $person->lastName, $person->picture?->url, $person->purpose], $presented->persons));
    }

    public function testAnotherAccountDoesNotEvenLearnThatThePersonExists(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');
        $stranger = new Reader(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), new PersonId(self::newIdentity()), true);

        $this->assertSame([], $this->cards()->ofIds([$ada->id()], $stranger));
        $this->expectException(UnknownPerson::class);

        $this->cards()->get($ada->id(), $stranger);
    }

    public function testTheCardsOfSeveralPersonsAreThoseThatExist(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');

        $cards = $this->cards()->ofIds([$ada->id(), new PersonId(self::newIdentity())], $this->readerWithTheRight());

        $this->assertSame([$ada->id()->value], array_map(static fn (PersonCard $card): string => $card->id, $cards));
    }

    public function testThePersonsReachedAmongSeveralIdsAreThoseThatExist(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');

        $reached = $this->cards()->reachedAmong([$ada->id(), new PersonId(self::newIdentity())], $this->readerWithTheRight());

        $this->assertSame([$ada->id()->value], array_map(static fn (PersonCard $card): string => $card->id, $reached->cards));
    }

    public function testACallingContactIsRecognizedByTheirPhoneNumberInTheAccount(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');

        $calling = $this->cards()->contactsWithPhoneNumber(PhoneNumber::of('03 88 00 00 00'), $this->readerWithTheRight());

        $this->assertSame([$ada->id()->value], array_map(static fn (PersonCard $card): string => $card->id, $calling));
    }

    public function testTheContactsComeInSlicesFoundByTheBeginningOfTheirName(): void
    {
        $this->aContact('Ada', 'Lovelace');
        $grace = $this->aContact('Grace', 'Hopper');
        $reader = $this->readerWithTheRight();

        $all = self::service(ContactPageRetriever::class)->sliceFor($reader, null, null, 1);
        $found = self::service(ContactPageRetriever::class)->sliceFor($reader, SearchKey::of('hop'), null, 20);

        $this->assertCount(1, $all->contacts);
        $this->assertNotNull($all->next);
        $this->assertSame([$grace->id()->value], array_map(static fn (PersonCard $card): string => $card->id, $found->contacts));
        $this->assertSame(self::names(ContactsIntent::cases()), $found->possibleIntents);
    }

    public function testAMemberWithoutTheRightFindsTheContactsByTheirNameNotTheirEmail(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');
        $reader = $this->readerWithoutTheRight();
        $retriever = self::service(ContactPageRetriever::class);

        $this->assertSame([$ada->id()->value], array_map(static fn (PersonCard $card): string => $card->id, $retriever->sliceFor($reader, SearchKey::of('lovel'), null, 20)->contacts));
        $this->assertSame([], $retriever->sliceFor($reader, SearchKey::of('ada@love'), null, 20)->contacts);
    }

    public function testTheIdsOfTheContactsFoundByTheBeginningOfTheirFirstOrLastNameAreAllRead(): void
    {
        $ada = $this->aContact('Ada', 'Lovelace');
        $adler = $this->aContactWithoutAnEmail('Charles', 'Adler');
        $this->aContact('Grace', 'Hopper');
        $retriever = self::service(ContactPageRetriever::class);

        $found = array_map(static fn (PersonId $id): string => $id->value, $retriever->idsFoundByName($this->readerWithTheRight(), self::searchKey('ad')));

        $this->assertEqualsCanonicalizing([$ada->id()->value, $adler->id()->value], $found);
    }

    public function testTheIdsOfTheContactsAreNotFoundByTheirEmail(): void
    {
        $this->aContact('Ada', 'Lovelace');

        $this->assertSame([], self::service(ContactPageRetriever::class)->idsFoundByName($this->readerWithTheRight(), self::searchKey('ada@love')));
    }

    public function testAContactWithoutAnEmailIsFoundByTheBeginningOfTheirFirstNameAsOfTheirLastName(): void
    {
        $alan = $this->aContactWithoutAnEmail('Alan', 'Turing');

        $this->assertSame([$alan->id()->value], $this->foundBy('ala', $this->readerWithTheRight()));
        $this->assertSame([$alan->id()->value], $this->foundBy('tur', $this->readerWithTheRight()));
        $this->assertSame([$alan->id()->value], $this->foundBy('ala', $this->readerWithoutTheRight()));
    }

    public function testARenamedContactIsFoundByTheirNewFirstNameOnly(): void
    {
        $alan = $this->aContactWithoutAnEmail('Alan', 'Turing');
        $alan->rename(new PersonName('Alonzo', 'Turing'), $this->readerWithTheRight(), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->persons()->save($alan);

        $this->assertSame([], $this->foundBy('ala', $this->readerWithTheRight()));
        $this->assertSame([$alan->id()->value], $this->foundBy('alo', $this->readerWithTheRight()));
    }

    public function testAContactWhoseFirstNameIsRemovedIsNoLongerFoundByIt(): void
    {
        $alan = $this->aContactWithoutAnEmail('Alan', 'Turing');
        $alan->rename(new PersonName(null, 'Turing'), $this->readerWithTheRight(), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->persons()->save($alan);

        $this->assertSame([], $this->foundBy('ala', $this->readerWithTheRight()));
    }

    public function testTheKeysWrittenAgainStillFindAContactByTheirFirstName(): void
    {
        $alan = $this->aContactWithoutAnEmail('Alan', 'Turing');

        self::service(DynamoPersonRepository::class)->writeTheKeysAgain();

        $this->assertSame([$alan->id()->value], $this->foundBy('ala', $this->readerWithTheRight()));
    }

    /**
     * @return list<string>
     */
    private function foundBy(string $search, Reader $reader): array
    {
        return array_map(static fn (PersonCard $card): string => $card->id, self::service(ContactPageRetriever::class)->sliceFor($reader, SearchKey::of($search), null, 20)->contacts);
    }

    private function aContactWithoutAnEmail(string $firstName, string $lastName): Person
    {
        $contact = Person::collect(new Gesture($this->account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new PersonId(self::newIdentity()), Purpose::Prospecting, new ContactCard(new PersonName($firstName, $lastName), new ContactDetails()));
        $this->persons()->save($contact);

        return $contact;
    }

    private function aContact(string $firstName, string $lastName): Person
    {
        $email = new Email(strtolower($firstName).'@'.strtolower($lastName).'.test');
        $contact = Person::collect(new Gesture($this->account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new PersonId(self::newIdentity()), Purpose::Prospecting, new ContactCard(new PersonName($firstName, $lastName), new ContactDetails($email, PhoneNumber::of('03 88 00 00 00'))));
        $contact->changePicture(new File('https://static.test/'.$lastName.'.png', 'png', 1024), $this->readerWithTheRight(), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->persons()->save($contact);

        return $contact;
    }

    private function cardOf(Person $person, Reader $reader): PersonCard
    {
        return $this->cards()->get($person->id(), $reader);
    }

    private function readerWithTheRight(): Reader
    {
        return new Reader(new MemberId(self::newIdentity()), $this->account, new PersonId(self::newIdentity()), true);
    }

    private function readerWithoutTheRight(): Reader
    {
        return new Reader(new MemberId(self::newIdentity()), $this->account, new PersonId(self::newIdentity()), false);
    }

    /**
     * @param list<\UnitEnum> $intents
     *
     * @return list<string>
     */
    private static function names(array $intents): array
    {
        return array_map(static fn (\UnitEnum $intent): string => $intent->name, $intents);
    }

    private function cards(): PersonCardRetriever
    {
        return self::service(PersonCardRetriever::class);
    }

    private function persons(): PersonRepository
    {
        return self::service(PersonRepository::class);
    }

    private static function searchKey(string $search): SearchKey
    {
        return SearchKey::of($search) ?? throw new \LogicException(sprintf('"%s" searches nothing', $search));
    }
}
