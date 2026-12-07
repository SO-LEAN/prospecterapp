<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\DirectoryExcerpt;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationIntent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationSupplement;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Model\WebPresence;
use Prospecter\Core\Prospecting\Domain\Rule\OrganizationPossibilities;
use Prospecter\Core\Prospecting\Domain\Service\OrphanContacts;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryOrganizationRepository;

/**
 * An organization's reading tells what its state offers. The aggregate refuses a call that the state does not
 * offer. So an intention must be refused exactly when the rule does not offer it (ADR 0088).
 */
class OrganizationIntentsTest extends TestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    private const string MINE = '0190a1c0-0000-7000-8000-000000000001';
    private const string PROSPECT = '0190a1c0-0000-7000-8000-000000000003';
    private const string HOLDING = '0190a1c0-0000-7000-8000-000000000004';
    private const string CONTACT = '0190a1c0-0000-7000-8000-000000000005';
    private const string NEW_CONTACT = '0190a1c0-0000-7000-8000-000000000006';
    private const string DUPLICATE = '0190a1c0-0000-7000-8000-000000000007';
    private const string FULL = 'with logo, holding, a contact and a possible duplicate';
    private const string AUTHOR = '0190a1c0-0000-7000-8000-0000000000aa';

    #[DataProvider('situations')]
    public function testAnIntentionIsRefusedExactlyWhenItIsNotOffered(OrganizationIntent $intent, string $state): void
    {
        $organization = $this->prospect($state);
        $organization->releaseEvents();
        $full = self::FULL === $state;
        $offered = in_array($intent, OrganizationPossibilities::given(hasLogo: $full, hasHolding: $full, hasContacts: $full, hasPossibleDuplicates: $full), true);

        $accepted = $this->isAccepted($intent, $organization, new MemberId(self::AUTHOR));

        $this->assertSame($offered, $accepted, sprintf('%s offered: %s', $intent->name, var_export($offered, true)));
        $this->assertSame($accepted, [] !== $organization->releaseEvents(), 'an accepted intention records what happened, a refused one nothing');
    }

    /**
     * @return iterable<string, array{OrganizationIntent, string}>
     */
    public static function situations(): iterable
    {
        foreach (OrganizationIntent::cases() as $intent) {
            foreach (['bare', self::FULL] as $state) {
                yield sprintf('%s, %s', $intent->name, $state) => [$intent, $state];
            }
        }
    }

    private function isAccepted(OrganizationIntent $intent, Organization $organization, MemberId $by): bool
    {
        try {
            $this->carryOut($intent, $organization, $by);
        } catch (NotFound|BusinessRuleViolation) {
            return false;
        }

        return true;
    }

    private function carryOut(OrganizationIntent $intent, Organization $organization, MemberId $by): void
    {
        match ($intent) {
            OrganizationIntent::ReviseLegalIdentity => $organization->reviseLegalIdentity(new LegalIdentity('ACME SAS'), $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::ChangeContactDetails => $organization->changeContactDetails(new ContactDetails(phoneNumber: PhoneNumber::of('03 88 00 00 00')), new WebPresence(ExternalReferences::none()), $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::Relocate => $organization->relocateTo(new Address(city: 'Colmar'), null, $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::WriteObservations => $organization->writeObservations('Rappeler lundi', $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::AttachToHolding => $organization->attachToHolding($this->holding(), $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::DetachFromHolding => $organization->detachFromHolding($by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::ChangeLogo => $organization->changeLogo($this->logo(), $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::RemoveLogo => $organization->removeLogo($by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::AddContact => $organization->addContact(new ContactId(self::NEW_CONTACT), $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::RemoveContact => $organization->removeContact(new ContactId(self::CONTACT), $by, new \DateTimeImmutable(self::AT), $this->orphans()),
            OrganizationIntent::StopProspecting => $organization->stopBeingProspected($by, new \DateTimeImmutable(self::AT), $this->orphans()),
            OrganizationIntent::DismissPossibleDuplicate => $organization->dismissSuspicionOf(new OrganizationId(self::DUPLICATE), $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::Complete => $organization->completeWith(new OrganizationSupplement(email: new Email('contact@acme.fr')), $by, new \DateTimeImmutable(self::AT)),
            OrganizationIntent::ReviseFromDirectory => $organization->reviseFromDirectory(new DirectoryExcerpt(corporateName: 'ACME'), null, $by, new \DateTimeImmutable(self::AT)),
        };
    }

    private function prospect(string $state): Organization
    {
        $prospect = Organization::prospectedBy($this->gesture(), new OrganizationId(self::PROSPECT), new StartingPoint(new LegalIdentity('ACME'), new ContactDetails()));

        if (self::FULL === $state) {
            $prospect->changeLogo($this->logo(), $this->prospector()->id, new \DateTimeImmutable(self::AT));
            $prospect->attachToHolding($this->holding(), $this->prospector()->id, new \DateTimeImmutable(self::AT));
            $prospect->addContact(new ContactId(self::CONTACT), $this->prospector()->id, new \DateTimeImmutable(self::AT));
            $prospect->suspectDuplicateOf(new OrganizationId(self::DUPLICATE), $this->prospector()->id, new \DateTimeImmutable(self::AT));
        }

        return $prospect;
    }

    /**
     * No other organization names the contacts. So every contact the organization lets go is left alone.
     */
    private function orphans(): OrphanContacts
    {
        return new OrphanContacts(new InMemoryOrganizationRepository(new InMemoryDatabase()));
    }

    private function holding(): Organization
    {
        return Organization::prospectedBy($this->gesture(), new OrganizationId(self::HOLDING), new StartingPoint(new LegalIdentity('Groupe ACME'), new ContactDetails()));
    }

    private function logo(): File
    {
        return new File('https://storage.test/acme.png', 'png', 1024);
    }

    private function prospector(): Prospector
    {
        return new Prospector(new MemberId(self::AUTHOR), new AccountId(self::MINE));
    }

    private function gesture(): Gesture
    {
        return new Gesture(new AccountId(self::MINE), new MemberId(self::AUTHOR), new \DateTimeImmutable(self::AT));
    }
}
