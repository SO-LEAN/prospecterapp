<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Domain\Event\PersonContactDetailsChanged;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\StateOf;

/**
 * A member's profile takes the email the member signs in with, the only email a member has.
 */
class PersonLoginEmailTest extends TestCase
{
    private const string COLLECTED_AT = '2026-11-18 09:00 UTC';
    private const string RECEIVED_AT = '2026-12-17 09:00 UTC';
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string MEMBER = '0190a1c0-0000-7000-8000-000000000002';
    private const string PROFILE = '0190a1c0-0000-7000-8000-000000000003';
    private const string ADMINISTRATOR = '0190a1c0-0000-7000-8000-000000000004';

    public function testAProfileWithoutAnEmailReceivesTheLoginEmailAndKeepsItsOtherDetails(): void
    {
        $profile = self::profileWith(new ContactDetails(null, PhoneNumber::of('0388000042'), 'FR'));

        $profile->receiveTheLoginEmail(new Email('alan@exemple.fr'), new MemberId(self::MEMBER), new \DateTimeImmutable(self::RECEIVED_AT));

        $this->assertEquals(new ContactDetails(new Email('alan@exemple.fr'), PhoneNumber::of('0388000042'), 'FR'), $profile->contactDetails());
    }

    public function testAProfileWithAnotherEmailTakesTheLoginEmail(): void
    {
        $profile = self::profileWith(new ContactDetails(new Email('alan.turing@solean.fr'), PhoneNumber::of('0388000042'), 'FR'));

        $profile->receiveTheLoginEmail(new Email('alan@exemple.fr'), new MemberId(self::MEMBER), new \DateTimeImmutable(self::RECEIVED_AT));

        $this->assertEquals(new ContactDetails(new Email('alan@exemple.fr'), PhoneNumber::of('0388000042'), 'FR'), $profile->contactDetails());
    }

    public function testTheMemberChangesTheirProfilesContactDetailsWhenItReceivesTheLoginEmail(): void
    {
        $profile = self::profileWith(new ContactDetails());

        $profile->receiveTheLoginEmail(new Email('alan@exemple.fr'), new MemberId(self::MEMBER), new \DateTimeImmutable(self::RECEIVED_AT));

        $this->assertEquals([new PersonContactDetailsChanged(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new PersonId(self::PROFILE), new \DateTimeImmutable(self::RECEIVED_AT))], $profile->releaseEvents());
    }

    public function testTheProfileIsModifiedWhenItReceivesTheLoginEmail(): void
    {
        $profile = self::profileWith(new ContactDetails());

        $profile->receiveTheLoginEmail(new Email('alan@exemple.fr'), new MemberId(self::MEMBER), new \DateTimeImmutable(self::RECEIVED_AT));

        $this->assertEquals(new \DateTimeImmutable(self::RECEIVED_AT), StateOf::the($profile)->object('modifiedAt', \DateTimeImmutable::class));
    }

    public function testAProfileThatAlreadyHasTheLoginEmailRecordsNothing(): void
    {
        $profile = self::profileWith(new ContactDetails(new Email('alan@exemple.fr')));

        $profile->receiveTheLoginEmail(new Email('alan@exemple.fr'), new MemberId(self::MEMBER), new \DateTimeImmutable(self::RECEIVED_AT));

        $this->assertSame([], $profile->releaseEvents());
    }

    private static function profileWith(ContactDetails $contactDetails): Person
    {
        $profile = Person::collect(new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::ADMINISTRATOR), new \DateTimeImmutable(self::COLLECTED_AT)), new PersonId(self::PROFILE), Purpose::Membership, new ContactCard(contactDetails: $contactDetails));
        $profile->releaseEvents();

        return $profile;
    }
}
