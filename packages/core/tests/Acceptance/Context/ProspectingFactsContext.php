<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\Prospecting\Contract\Event\ContactStatusChanged;
use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationStatusChanged;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * The facts that Prospecting publishes each time an organization or an exchange changes (ADR 0046). The event is
 * the contract. The scenarios read the last event published about what they name.
 */
final class ProspectingFactsContext implements Context
{
    use SharesTheScenario;

    private const array STATUSES = ['planifié' => 'planned', 'fait' => 'done', 'manqué' => 'missed', 'annulé' => 'cancelled'];

    #[Then('/^le fait publié de "(?<name>[^"]+)" est (?<presence>présente|absente), (?<location>géolocalisée|non géolocalisée), révision (?<revision>\d+)$/')]
    public function theFactsOfTheOrganization(string $name, string $presence, string $location, int $revision): void
    {
        $organizationId = $this->scenario->idOf($name);
        $published = array_filter($this->application->events->published(OrganizationFactsChanged::class), static fn (OrganizationFactsChanged $facts): bool => $facts->organizationId === $organizationId);
        $last = array_last($published);

        $last = Expect::present($last, sprintf('No facts of "%s" were published', $name));
        Expect::same(
            ['present' => 'présente' === $presence, 'located' => 'géolocalisée' === $location, 'revision' => $revision, 'accountId' => $this->scenario->meAsProspector()->accountId->value],
            ['present' => $last->present, 'located' => $last->located, 'revision' => $last->revision, 'accountId' => $last->accountId],
        );
    }

    #[Then('les faits de :name ne sont publiés qu\'une fois')]
    public function theFactsOfTheOrganizationArePublishedOnce(string $name): void
    {
        $organizationId = $this->scenario->idOf($name);

        Expect::same(1, count(array_filter($this->application->events->published(OrganizationFactsChanged::class), static fn (OrganizationFactsChanged $facts): bool => $facts->organizationId === $organizationId)));
    }

    #[Then('aucun fait d\'organisation n\'est publié')]
    public function noFactsOfOrganizationArePublished(): void
    {
        Expect::same([], $this->application->events->published(OrganizationFactsChanged::class));
    }

    #[Then('la commune publiée de :name est :municipality, en :country')]
    public function theMunicipalityPublishedOf(string $name, string $municipality, string $country): void
    {
        $organizationId = $this->scenario->idOf($name);
        $last = array_last(array_filter($this->application->events->published(OrganizationFactsChanged::class), static fn (OrganizationFactsChanged $facts): bool => $facts->organizationId === $organizationId));

        $last = Expect::present($last, sprintf('No facts of "%s" were published', $name));
        Expect::same([$municipality, $country], [$last->municipalityCode, $last->country]);
    }

    #[Then('les contacts publiés de :name sont :contacts')]
    public function theContactsPublishedOf(string $name, string $contacts): void
    {
        $organizationId = $this->scenario->idOf($name);
        $last = array_last(array_filter($this->application->events->published(OrganizationFactsChanged::class), static fn (OrganizationFactsChanged $facts): bool => $facts->organizationId === $organizationId));

        $last = Expect::present($last, sprintf('No facts of "%s" were published', $name));
        Expect::same($contacts, implode(', ', array_map(fn (string $id): string => $this->scenario->nameOfPerson(new PersonId($id)), $last->contacts ?? [])));
    }

    #[Then('/^les statuts publiés de "(?<name>[^"]+)" sont « (?<statuses>[^»]+) »$/')]
    public function theStatusesPublishedOfTheContact(string $name, string $statuses): void
    {
        $contactId = $this->scenario->personIdOf($name);
        $published = array_filter($this->application->events->published(ContactStatusChanged::class), static fn (ContactStatusChanged $changed): bool => $changed->contactId === $contactId);

        Expect::same(
            array_map(fn (string $status): array => [$this->scenario->meAsProspector()->accountId->value, Vocabulary::contactProspectingStatus($status)], explode(', ', $statuses)),
            array_values(array_map(static fn (ContactStatusChanged $changed): array => [$changed->accountId, $changed->status], $published)),
        );
    }

    #[Then('/^les statuts publiés de l\'organisation "(?<name>[^"]+)" sont « (?<statuses>[^»]+) »$/')]
    public function theStatusesPublishedOfTheOrganization(string $name, string $statuses): void
    {
        $organizationId = $this->scenario->idOf($name);
        $published = array_filter($this->application->events->published(OrganizationStatusChanged::class), static fn (OrganizationStatusChanged $changed): bool => $changed->organizationId === $organizationId);

        Expect::same(
            array_map(fn (string $status): array => [$this->scenario->meAsProspector()->accountId->value, Vocabulary::prospectingStatus($status)], explode(', ', $statuses)),
            array_values(array_map(static fn (OrganizationStatusChanged $changed): array => [$changed->accountId, $changed->status], $published)),
        );
    }

    #[Then('/^le fait publié de cet échange est présent, (?<status>planifié|fait|manqué|annulé), noté le "(?<moment>[^"]+)", révision (?<revision>\d+)$/')]
    public function theFactsOfThePresentExchange(string $status, string $moment, int $revision): void
    {
        $this->expectTheLastFactsOfTheExchange(['present' => true, 'status' => self::STATUSES[$status], 'notedAt' => $moment, 'revision' => $revision]);
    }

    #[Then('le fait publié de cet échange est absent, révision :revision')]
    public function theFactsOfTheErasedExchange(int $revision): void
    {
        $this->expectTheLastFactsOfTheExchange(['present' => false, 'status' => null, 'notedAt' => null, 'revision' => $revision]);
    }

    /**
     * @param array{present: bool, status: ?string, notedAt: ?string, revision: int} $expected with the moment written in French
     */
    private function expectTheLastFactsOfTheExchange(array $expected): void
    {
        $exchangeId = $this->scenario->theExchange();
        $published = array_filter($this->application->events->published(ExchangeFactsChanged::class), static fn (ExchangeFactsChanged $facts): bool => $facts->exchangeId === $exchangeId);
        $last = array_last($published);

        $last = Expect::present($last, 'No facts of the exchange were published');
        Expect::same($expected, ['present' => $last->present, 'status' => $last->status, 'notedAt' => null === $last->notedAt ? null : Vocabulary::describeFrenchMoment($last->notedAt), 'revision' => $last->revision]);
    }
}
