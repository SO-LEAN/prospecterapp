<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultContactTags\ConsultContactTags;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags\ConsultOrganizationTags;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultSuggestedTags\ConsultSuggestedTags;
use Prospecter\Core\Campaigns\Application\Tagging\InheritedTagResponse;
use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationFact;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId as CampaignsOrganizationId;
use Prospecter\Core\Prospecting\Application\Organization\LocateAgain\LocateAgain;
use Prospecter\Core\Prospecting\Application\Organization\Relocate\Relocate;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Location\GeoPoint;
use Prospecter\Core\SharedKernel\Domain\Location\Location;
use Tests\Core\Acceptance\Expect;

final class GeographicTagsContext implements Context
{
    use SharesTheScenario;

    private const string ADDRESS_PARTS = ', ';
    private const int TERMINAL_REVISION = 0;

    private ?int $locatedAgain = null;

    #[Given('le géocodeur connaît les communes :')]
    public function theGeocoderKnowsTheMunicipalities(TableNode $table): void
    {
        foreach ($table->getHash() as $row) {
            $this->application->geoLocation->know($row['lieu'], 0.0, 0.0, $row['commune']);
        }
    }

    #[Given('/^le géocodeur trouve "(?<place>[^"]+)" à [^(]+ \\((?<code>\\w+)\\)$/')]
    public function theGeocoderFinds(string $place, string $code): void
    {
        $this->application->geoLocation->know($place, 0.0, 0.0, $code);
    }

    /**
     * The address as written on one line: its street, then its postal code and city, then its country code when given.
     * A single part is a city.
     */
    #[When('je déménage :name au :address')]
    public function iRelocateTo(string $name, string $address): void
    {
        $parts = explode(self::ADDRESS_PARTS, $address);

        if (1 === count($parts)) {
            $this->relocate($name, null, null, $address, null);

            return;
        }

        [$postalCode, $city] = explode(' ', $parts[1], 2);
        $this->relocate($name, $parts[0], $postalCode, $city, $parts[2] ?? null);
    }

    #[Given('/^"(?<name>[^"]+)" est située à (?<place>[^" ]+)$/')]
    public function isLocatedIn(string $name, string $place): void
    {
        $this->relocate($name, null, null, $place, null);
    }

    #[Given('/^l\'organisation "(?<name>[^"]+)" appartient à "(?<owner>[^"]+)", située à (?<place>[^" ]+)$/')]
    public function anOrganizationLocatedIn(string $name, string $owner, string $place): void
    {
        $this->scenario->save($name, Organization::prospectedBy(
            $this->scenario->aGestureIn($this->scenario->accountIdOf($owner)),
            new OrganizationId($this->application->newIdentity()),
            new StartingPoint(new LegalIdentity($name), new ContactDetails()),
        ));
        $this->isLocatedIn($name, $place);
    }

    /** Geocoded before the municipality merged into a new one. The code is no longer the one the geocoder returns. */
    #[Given('/^"(?<name>[^"]+)" a été géocodée à (?<place>.+) \((?<code>\w+)\), commune fusionnée depuis \d+$/')]
    public function wasGeocodedIn(string $name, string $place, string $code): void
    {
        $organization = $this->scenario->organizationNamed($name);
        $organization->relocateTo(new Address(city: $place), new Location(new GeoPoint(0.0, 0.0), $code), by: $this->scenario->managerOf($organization), at: $this->application->now());
        $this->application->organizations->save($organization);
    }

    /** Located before Prospecter kept the municipality code that the geocoder returns. */
    #[Given(':name a été située à :place sans son code commune')]
    public function wasLocatedWithoutItsMunicipality(string $name, string $place): void
    {
        $organization = $this->scenario->organizationNamed($name);
        $organization->relocateTo(new Address(city: $place), new Location(new GeoPoint(7.75, 48.58), 'none'), by: $this->scenario->managerOf($organization), at: $this->application->now());
        new \ReflectionProperty(Organization::class, 'municipalityCode')->setValue($organization, null);
        $this->application->organizations->save($organization);
    }

    /**
     * Recorded before the facts carried the locality (ADR 0142), at the revision the organization still has.
     */
    #[Given('Campaigns garde le fait de :name à sa révision, sans sa commune')]
    public function campaignsKeepsTheFactWithoutItsLocality(string $name): void
    {
        $kept = $this->keptFactOf($name);
        $this->application->campaignsFacts->record(new OrganizationFact($kept->accountId, $kept->id, $kept->revision, $kept->present, $kept->contacts, Locality::unknown()), $kept);
    }

    /**
     * The worker recorded it once the organization was no longer prospected, while the rebuild still read it as
     * prospected.
     */
    #[Given('Campaigns garde le fait terminal de :name, reçu pendant la reconstruction')]
    public function campaignsKeepsTheTerminalFact(string $name): void
    {
        $kept = $this->keptFactOf($name);
        $this->application->campaignsFacts->record(new OrganizationFact($kept->accountId, $kept->id, self::TERMINAL_REVISION, false, [], Locality::unknown()), $kept);
    }

    #[When('le dernier fait de :name est délivré une fois de plus')]
    public function theLastFactIsDeliveredAgain(string $name): void
    {
        $organizationId = $this->scenario->idOf($name);
        $published = array_filter(
            $this->application->events->published(OrganizationFactsChanged::class),
            static fn (OrganizationFactsChanged $fact): bool => $fact->organizationId === $organizationId,
        );
        $this->application->publishAgain(Expect::present(array_last($published), sprintf('No fact of %s was published', $name)));
    }

    #[When('les organisations situées sans code commune sont géocodées à nouveau')]
    public function theOrganizationsAreLocatedAgain(): void
    {
        $this->locatedAgain = $this->application->locateOrganizationsAgain();
    }

    #[When(':name est géocodée à nouveau')]
    public function isLocatedAgain(string $name): void
    {
        $this->application->dispatch(new LocateAgain($this->scenario->idOf($name), $this->application->now()));
    }

    #[Then('les tags automatiques de mon compte sont :tags')]
    public function theAutomaticTagsOfMyAccountAre(string $tags): void
    {
        $suggested = $this->application->consultSuggestedTags(new ConsultSuggestedTags($this->application->signedIn()));

        Expect::same($tags, implode(' ', $suggested->automatic ?? []));
    }

    #[Then('les tags géographiques de mon compte sont :tags')]
    public function theGeographicTagsOfMyAccountAre(string $tags): void
    {
        $suggested = $this->application->consultSuggestedTags(new ConsultSuggestedTags($this->application->signedIn()));

        Expect::same($tags, implode(' ', $suggested->geographic ?? []));
    }

    #[Then('aucune organisation n\'a été géocodée à nouveau')]
    public function noOrganizationWasLocatedAgain(): void
    {
        Expect::same(0, $this->locatedAgain);
    }

    #[Then(':name est située :tags')]
    public function isLocatedBy(string $name, string $tags): void
    {
        Expect::same($tags, implode(' ', $this->automaticTagsOf($name)));
    }

    #[Then(':name n\'a aucun tag géographique')]
    public function hasNoGeographicTag(string $name): void
    {
        Expect::same([], $this->automaticTagsOf($name));
    }

    #[Then('/^"(?<contact>[^"]+)" porte (?<tags>"#[^"]+"(?: et "[^"]+")*)$/')]
    public function carries(string $contact, string $tags): void
    {
        $kept = $this->application->consultContactTags(new ConsultContactTags($this->application->signedIn(), $this->scenario->personIdOf($contact)));
        $response = $kept->contact ?? throw new \LogicException(sprintf('The tags of %s were refused', $contact));
        $carried = [...$response->own, ...array_map(static fn (InheritedTagResponse $tag): string => $tag->name, $response->inherited), ...$response->automatic];
        preg_match_all('/#\w+/', $tags, $expected);

        foreach ($expected[0] as $tag) {
            Expect::that(in_array($tag, $carried, true), sprintf('%s does not carry %s, only %s', $contact, $tag, implode(' ', $carried)));
        }
    }

    private function keptFactOf(string $name): OrganizationFact
    {
        $organization = $this->scenario->organizationNamed($name);
        $kept = $this->application->campaignsFacts->find(new OrganizationFact($organization->accountId(), new CampaignsOrganizationId($organization->id()->value), self::TERMINAL_REVISION, false, [], Locality::unknown()));

        return $kept instanceof OrganizationFact ? $kept : throw new \LogicException(sprintf('Campaigns keeps no fact of %s', $name));
    }

    /**
     * @return list<string>
     */
    private function automaticTagsOf(string $name): array
    {
        $kept = $this->application->consultOrganizationTags(new ConsultOrganizationTags($this->application->signedIn(), [$this->scenario->idOf($name)]));

        return $kept?->organizations[0]->automatic ?? throw new \LogicException(sprintf('The tags of %s were refused: %s', $name, $this->application->refusal()?->getMessage()));
    }

    private function relocate(string $name, ?string $street, ?string $postalCode, ?string $city, ?string $country): void
    {
        $this->application->dispatch(new Relocate($this->application->signedIn(), $this->scenario->idOf($name), $street, $postalCode, $city, $country, $this->application->now()));
    }
}
