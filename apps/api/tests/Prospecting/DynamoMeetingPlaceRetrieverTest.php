<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\ContactMeetingPlace;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\MeetingPlace;
use Prospecter\Core\Prospecting\Application\Port\MeetingPlaceRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The place proposed to meet a contact is the address of an organization of the reader's account that names them,
 * read from the links `CONTACT#<person>` and the organizations' items, without restoring them (ADR 0088).
 */
class DynamoMeetingPlaceRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-11-13 10:00 UTC';

    private Prospector $prospector;
    private ContactId $contact;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
        $this->contact = new ContactId(self::newIdentity());
    }

    public function testTheAddressOfTheContactsOrganizationIsProposed(): void
    {
        $acme = $this->prospectWithTheContact($this->prospector, new Address('12 rue de la Paix', '75002', 'Paris', 'FR'));

        $this->assertEquals(new ContactMeetingPlace(new MeetingPlace($acme->id()->value, '12 rue de la Paix', '75002', 'Paris', 'FR')), $this->proposed());
    }

    public function testAnOrganizationWithoutAnAddressIsPassedOver(): void
    {
        $this->prospectWithTheContact($this->prospector, null, new OrganizationId('01890000-0000-7000-8000-000000000002'));
        $located = $this->prospectWithTheContact($this->prospector, new Address(city: 'Lyon'), new OrganizationId('01890000-0000-7000-8000-000000000001'));

        $this->assertEquals(new ContactMeetingPlace(new MeetingPlace($located->id()->value, null, null, 'Lyon', null)), $this->proposed());
    }

    public function testNoPlaceIsProposedWhenNoOrganizationOfTheContactHasAnAddress(): void
    {
        $this->prospectWithTheContact($this->prospector, null);

        $this->assertEquals(new ContactMeetingPlace(null), $this->proposed());
    }

    public function testACountryAloneGivesNoPlace(): void
    {
        $this->prospectWithTheContact($this->prospector, new Address(country: 'FR'));

        $this->assertEquals(new ContactMeetingPlace(null), $this->proposed());
    }

    public function testAnotherAccountsOrganizationGivesNoPlace(): void
    {
        $this->prospectWithTheContact($this->prospector, null);
        $this->prospectWithTheContact(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), new Address(city: 'Lyon'));

        $this->assertEquals(new ContactMeetingPlace(null), $this->proposed());
    }

    public function testAPersonNoOrganizationOfTheAccountNamesIsUnknown(): void
    {
        $this->prospectWithTheContact(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), new Address(city: 'Lyon'));

        $this->expectExceptionObject(UnknownContact::identifiedBy($this->contact));

        $this->proposed();
    }

    public function testAContactToAttachGivesNoPlaceAndTheirHolder(): void
    {
        $holder = new Prospector(new MemberId(self::newIdentity()), $this->prospector->accountId);
        $this->contactToAttachMetBy($holder);

        $this->assertEquals(new ContactMeetingPlace(null, $holder->id->value), $this->proposed());
    }

    public function testAnotherAccountsContactToAttachIsUnknown(): void
    {
        $this->contactToAttachMetBy(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())));

        $this->expectExceptionObject(UnknownContact::identifiedBy($this->contact));

        $this->proposed();
    }

    private function proposed(): ContactMeetingPlace
    {
        return self::service(MeetingPlaceRetriever::class)->proposedFor($this->contact, $this->prospector->accountId);
    }

    private function prospectWithTheContact(Prospector $prospector, ?Address $address, ?OrganizationId $id = null): Organization
    {
        $at = new \DateTimeImmutable(self::NOW);
        $organization = Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, $at), $id ?? new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('ACME'), new ContactDetails()));
        $organization->addContact($this->contact, $prospector->id, $at);
        $organization->relocateTo($address, null, $prospector->id, $at);
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }

    private function contactToAttachMetBy(Prospector $holder): void
    {
        $at = new \DateTimeImmutable(self::NOW);
        self::service(ContactToAttachRepository::class)->save(ContactToAttach::metBy($holder, $this->contact, $at, $at));
    }
}
