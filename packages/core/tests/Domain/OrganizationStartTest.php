<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStarted;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Model\WebPresence;
use Prospecter\Core\Prospecting\Domain\Model\Website;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Link\Designated;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;
use Prospecter\Core\SharedKernel\Domain\Location\GeoPoint;
use Prospecter\Core\SharedKernel\Domain\Location\Location;
use Tests\Core\Double\StateOf;

/**
 * An organization starts with what the prospector knows about it. Its start is one fact, whatever it starts with.
 */
final class OrganizationStartTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string ME = '0190a1c0-0000-7000-8000-000000000002';
    private const string ACME = '0190a1c0-0000-7000-8000-000000000003';
    private const string GROUP = '0190a1c0-0000-7000-8000-000000000004';
    private const string THEIR_ACCOUNT = '0190a1c0-0000-7000-8000-000000000005';
    private const string AT = '2026-11-29 10:00 UTC';

    public function testAnOrganizationStartedWithEverythingKnownRecordsItsStartOnly(): void
    {
        $organization = $this->started(new StartingPoint(
            new LegalIdentity('ACME'),
            new ContactDetails(),
            new WebPresence(ExternalReferences::none(), new Website('https://www.acme.fr')),
            new Address(city: 'Strasbourg'),
            new Location(new GeoPoint(7.75, 48.58), '67482'),
            'Rencontré au salon',
            $this->group(),
        ));

        $this->assertEquals([new ProspectingStarted(new AccountId(self::ACCOUNT), new MemberId(self::ME), new OrganizationId(self::ACME), new OrganizationId(self::GROUP), new \DateTimeImmutable(self::AT))], $organization->releaseEvents());
    }

    public function testItKeepsWhatItStartsWith(): void
    {
        $references = ExternalReferences::designating(['https://www.linkedin.com/company/acme-corp'], Designated::Organization);
        $address = new Address('1 place de la Gare', '67000', 'Strasbourg', 'FR');

        $state = StateOf::the($this->started(new StartingPoint(
            new LegalIdentity('ACME'),
            new ContactDetails(),
            new WebPresence($references, new Website('https://www.acme.fr')),
            $address,
            new Location(new GeoPoint(7.75, 48.58), '67482'),
            'Rencontré au salon',
            $this->group(),
        )));

        $this->assertEquals(
            [$references, new Website('https://www.acme.fr'), $address, new GeoPoint(7.75, 48.58), '67482', 'Rencontré au salon', new OrganizationId(self::GROUP)],
            [$state->value('references'), $state->value('website'), $state->value('address'), $state->value('geoPoint'), $state->value('municipalityCode'), $state->value('observations'), $state->value('holdingId')],
        );
    }

    public function testAnEmptyAddressIsNoAddress(): void
    {
        $organization = $this->started(new StartingPoint(new LegalIdentity('ACME'), new ContactDetails(), address: new Address()));

        $this->assertNull(StateOf::the($organization)->value('address'));
    }

    public function testItDoesNotKnowAHoldingOfAnotherAccount(): void
    {
        $theirs = Organization::prospectedBy(new Gesture(new AccountId(self::THEIR_ACCOUNT), new MemberId(self::ME), new \DateTimeImmutable(self::AT)), new OrganizationId(self::GROUP), new StartingPoint(new LegalIdentity('Initech'), new ContactDetails()));

        $this->expectExceptionObject(UnknownOrganization::identifiedBy(new OrganizationId(self::GROUP)));

        $this->started(new StartingPoint(new LegalIdentity('ACME'), new ContactDetails(), holding: $theirs));
    }

    private function started(StartingPoint $start): Organization
    {
        return Organization::prospectedBy($this->gesture(), new OrganizationId(self::ACME), $start);
    }

    private function group(): Organization
    {
        $group = Organization::prospectedBy($this->gesture(), new OrganizationId(self::GROUP), new StartingPoint(new LegalIdentity('Groupe ACME'), new ContactDetails()));
        $group->releaseEvents();

        return $group;
    }

    private function gesture(): Gesture
    {
        return new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::ME), new \DateTimeImmutable(self::AT));
    }
}
