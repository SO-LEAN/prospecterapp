<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Domain\Event\ProfileCollected;
use Prospecter\Core\PersonalData\Domain\Model\Civility;
use Prospecter\Core\PersonalData\Domain\Model\ContactSupplement;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonIntent;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Rule\PersonPossibilities;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;

/**
 * A person refuses a change exactly when the rule does not offer it, like organizations and accounts do (ADR
 * 0088). The rule offers it to the person themself. It also offers it to a member with the right, for a person
 * their account prospects.
 */
class PersonIntentsTest extends TestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string OTHER_ACCOUNT = '0190a1c0-0000-7000-8000-000000000002';
    private const string PERSON = '0190a1c0-0000-7000-8000-000000000003';
    private const string COLLEAGUE = '0190a1c0-0000-7000-8000-000000000004';

    public function testCollectingAProfileRecordsIt(): void
    {
        $person = Person::collect(new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::COLLEAGUE), new \DateTimeImmutable(self::AT)), new PersonId(self::PERSON), Purpose::Membership);

        $this->assertEquals([new ProfileCollected(new AccountId(self::ACCOUNT), new MemberId(self::COLLEAGUE), new PersonId(self::PERSON), new \DateTimeImmutable(self::AT))], $person->releaseEvents());
    }

    #[DataProvider('situations')]
    public function testAnIntentionIsRefusedExactlyWhenItIsNotOffered(PersonIntent $intent, Purpose $purpose, Reader $reader): void
    {
        $person = Person::collect(new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::COLLEAGUE), new \DateTimeImmutable(self::AT)), new PersonId(self::PERSON), $purpose);
        $person->releaseEvents();
        $offered = in_array($intent, PersonPossibilities::given($reader, new PersonId(self::PERSON), new AccountId(self::ACCOUNT), $purpose), true);

        $accepted = $this->isAccepted($intent, $person, $reader);

        $this->assertSame($offered, $accepted);
        $this->assertSame($accepted, [] !== $person->releaseEvents(), 'an accepted intention records what happened, a refused one nothing');
    }

    /**
     * @return iterable<string, array{PersonIntent, Purpose, Reader}>
     */
    public static function situations(): iterable
    {
        $readers = [
            'the person' => new Reader(self::member(), new AccountId(self::ACCOUNT), new PersonId(self::PERSON), false),
            'a colleague with the right' => new Reader(self::member(), new AccountId(self::ACCOUNT), new PersonId(self::COLLEAGUE), true),
            'a colleague without the right' => new Reader(self::member(), new AccountId(self::ACCOUNT), new PersonId(self::COLLEAGUE), false),
            'another account' => new Reader(self::member(), new AccountId(self::OTHER_ACCOUNT), new PersonId(self::COLLEAGUE), true),
        ];

        foreach (PersonIntent::cases() as $intent) {
            foreach (Purpose::cases() as $purpose) {
                foreach ($readers as $who => $reader) {
                    yield sprintf('%s of a %s person by %s', $intent->name, $purpose->name, $who) => [$intent, $purpose, $reader];
                }
            }
        }
    }

    public function testAColleagueWithTheRightChangesAProspectedPersonButNotAColleague(): void
    {
        $withTheRight = new Reader(self::member(), new AccountId(self::ACCOUNT), new PersonId(self::COLLEAGUE), true);

        $this->assertSame(PersonIntent::cases(), PersonPossibilities::given($withTheRight, new PersonId(self::PERSON), new AccountId(self::ACCOUNT), Purpose::Prospecting));
        $this->assertSame([], PersonPossibilities::given($withTheRight, new PersonId(self::PERSON), new AccountId(self::ACCOUNT), Purpose::Membership));
    }

    private static function member(): MemberId
    {
        return new MemberId('0190a1c0-0000-7000-8000-0000000000aa');
    }

    /**
     * Flags the person as a possible duplicate and discards the events this records. The test then judges the
     * dismissal only.
     */
    private function suspectedDuplicateOf(Person $person): PersonId
    {
        $duplicate = new PersonId('0190a1c0-0000-7000-8000-000000000005');
        $person->suspectDuplicateOf($duplicate, self::member(), new \DateTimeImmutable(self::AT));
        $person->releaseEvents();

        return $duplicate;
    }

    private function isAccepted(PersonIntent $intent, Person $person, Reader $by): bool
    {
        try {
            match ($intent) {
                PersonIntent::Rename => $person->rename(new PersonName('Ada'), $by, new \DateTimeImmutable(self::AT)),
                PersonIntent::ChangeJobTitle => $person->changeJobTitle('Directrice commerciale', $by, new \DateTimeImmutable(self::AT)),
                PersonIntent::ChangeCivility => $person->changeCivility(Civility::Ms, $by, new \DateTimeImmutable(self::AT)),
                PersonIntent::ChangeContactDetails => $person->changeContactDetails(new ContactDetails(phoneNumber: PhoneNumber::of('03 88 00 00 00')), ExternalReferences::none(), $by, new \DateTimeImmutable(self::AT)),
                PersonIntent::ChangePicture => $person->changePicture(new File('https://storage.test/ada.png', 'png', 1024), $by, new \DateTimeImmutable(self::AT)),
                PersonIntent::Forget => $person->forget($by, new \DateTimeImmutable(self::AT)),
                PersonIntent::DismissPossibleDuplicate => $person->dismissSuspicionOf($this->suspectedDuplicateOf($person), $by, new \DateTimeImmutable(self::AT)),
                PersonIntent::Complete => $person->completeWith(new ContactSupplement(Civility::Ms, 'Directrice technique'), $by, new \DateTimeImmutable(self::AT)),
            };
        } catch (NotFound|BusinessRuleViolation) {
            return false;
        }

        return true;
    }
}
