<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Prospecting\Application\Exchange\NoteOrganizationExchange\NoteOrganizationExchange;
use Prospecter\Core\Prospecting\Application\Organization\StartProspecting\StartProspecting;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\Reporting\Application\ConsultFigures\ConsultFigures;
use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\ConsultFigures\MonthFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\RegionFigure;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFigures;
use Prospecter\Core\Reporting\Domain\Model\OrganizationFact;
use Prospecter\Core\Reporting\Domain\Model\OrganizationId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;
use Tests\Core\Double\RebuildInterrupted;

/**
 * The figures that Reporting keeps from the other contexts' facts (ADR 0103): the facts it receives, its rebuilds,
 * and the figures a member views.
 */
final class ReportingContext implements Context
{
    use SharesTheScenario;

    private const string ELSEWHERE = 'ailleurs';

    private const array FIGURES = [
        'organisations prospectées' => 'activeOrganizations',
        'organisations géolocalisées' => 'locatedOrganizations',
        'organisations non géolocalisées' => 'unlocatedOrganizations',
        'contacts' => 'contacts',
        'échanges' => 'exchanges',
        'échanges du mois' => 'exchangesThisMonth',
    ];

    #[Given('les chiffres ont été recalculés')]
    #[When('les chiffres sont recalculés')]
    #[When('il est relancé jusqu\'au bout')]
    public function theFiguresAreRebuilt(): void
    {
        $this->application->dispatch(new RebuildFigures());
        Expect::that(null === $this->application->refusal(), sprintf('The figures were expected to be rebuilt, got: %s', $this->application->refusal()?->getMessage()));
    }

    #[When('les chiffres sont recalculés, et qu\'avant qu\'il ne s\'achève je commence à prospecter l\'organisation :')]
    public function theFiguresAreRebuiltWhileIStartProspecting(TableNode $table): void
    {
        $this->application->projectionVersions->beforeTheNextActivation(fn () => $this->startProspecting($table));
        $this->theFiguresAreRebuilt();
    }

    #[Given('un recalcul achevé, et un fait enregistré dans l\'ancienne version après qu\'il l\'a retirée')]
    public function aRebuildWasCompletedThenAFactRecordedInTheFormerVersion(): void
    {
        $former = $this->application->projectionVersions->active() ?? throw new \LogicException('A rebuild was expected to have activated a version');
        $this->application->projectionVersions->afterTheNextActivation(fn () => $this->application->recordIn($former, $this->aFactOfAnotherOrganization()));
        $this->theFiguresAreRebuilt();
    }

    #[Given('un recalcul interrompu')]
    #[Given('un recalcul interrompu, sa version encore en construction')]
    public function aRebuildWasInterrupted(): void
    {
        $this->application->projectionVersions->interruptTheNextActivation();

        try {
            $this->application->dispatch(new RebuildFigures());
        } catch (RebuildInterrupted) {
            return;
        }

        throw new \LogicException('The rebuild was expected to be interrupted');
    }

    #[When('les chiffres sont recalculés, et que pendant qu\'il vide les versions abandonnées je commence à prospecter l\'organisation :')]
    public function theFiguresAreRebuiltWhileIStartProspectingDuringTheRemoval(TableNode $table): void
    {
        $this->application->projectionVersions->whileRemovingTheAbandoned(fn () => $this->startProspecting($table));
        $this->theFiguresAreRebuilt();
    }

    #[Then('seule la nouvelle version active garde des faits et des chiffres')]
    public function onlyTheActiveVersionKeepsFactsAndFigures(): void
    {
        $versions = $this->application->projectionVersions;

        Expect::same([$versions->active()], $versions->versionsKeepingFactsOrFigures());
    }

    #[Given('/^Reporting (?:a reçu|reçoit) le fait de "(?<name>[^"]+)" : (?<presence>présente|absente), (?<location>géolocalisée|non géolocalisée), révision (?<revision>\d+)$/')]
    public function reportingReceivesTheFactsOf(string $name, string $presence, string $location, int $revision): void
    {
        $this->application->publishAgain($this->factsOf($name, $presence, $location, $revision));
    }

    #[When('Reporting reçoit encore le dernier fait publié de :name')]
    public function reportingReceivesTheLastFactsAgain(string $name): void
    {
        $organizationId = $this->scenario->idOf($name);
        $last = array_last(array_filter($this->application->events->published(OrganizationFactsChanged::class), static fn (OrganizationFactsChanged $facts): bool => $facts->organizationId === $organizationId));
        $this->application->publishAgain(Expect::present($last, sprintf('No facts of "%s" were published', $name)));
    }

    #[When('Reporting reçoit en même temps les faits :')]
    public function reportingReceivesFactsAtTheSameTime(TableNode $table): void
    {
        $this->application->publishAtTheSameTime(...array_map(
            fn (array $row): OrganizationFactsChanged => $this->factsOf($row['organisation'], $row['présence'], $row['géolocalisation'], (int) $row['révision']),
            $table->getColumnsHash(),
        ));
    }

    #[Then('mes chiffres sont :')]
    public function myFiguresAre(TableNode $table): void
    {
        $figures = $this->myFigures();
        $expected = array_map(intval(...), Vocabulary::rows($table));

        Expect::same($expected, array_map(static fn (string $label): int => $figures->{self::FIGURES[$label]}, array_combine(array_keys($expected), array_keys($expected))));
    }

    #[Then('mes échanges par mois sont :')]
    public function myExchangesByMonthAre(TableNode $table): void
    {
        $byMonth = array_column(array_map(static fn (MonthFigure $month): array => [$month->month, $month->exchanges], $this->myFigures()->exchangesByMonth), 1, 0);

        Expect::same(array_map(intval(...), Vocabulary::rows($table)), $byMonth);
    }

    #[Given('j\'ai noté ces appels reçus de :organization elle-même :')]
    public function iNotedTheseCallsFrom(string $organization, TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $this->application->itIs(Vocabulary::frenchMoment($row['jour'].' à 12h00'));

            for ($call = 1; $call <= (int) $row['appels']; ++$call) {
                $this->noteACallFrom($organization);
            }
        }
    }

    #[Given('je prospecte des organisations dans ces villes :')]
    public function iProspectOrganizationsIn(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            for ($organization = 1; $organization <= (int) $row['organisations']; ++$organization) {
                $this->startProspectingIn(sprintf('%s %d', $row['ville'], $organization), $row['ville']);
            }
        }
    }

    #[Given('Reporting a reçu les faits d\'organisations placées dans ces communes :')]
    public function reportingReceivedTheFactsOfOrganizationsLocatedIn(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            for ($organization = 1; $organization <= (int) $row['organisations']; ++$organization) {
                $this->application->publishAgain(new OrganizationFactsChanged($this->scenario->meAsProspector()->accountId->value, $this->application->newIdentity(), 1, true, true, [], $row['commune'], $row['pays'] ?? null, $this->application->now()));
            }
        }
    }

    #[Then('mes organisations placées par région sont :')]
    public function myLocatedOrganizationsByRegionAre(TableNode $table): void
    {
        $figures = $this->myFigures();
        $byRegion = array_column(array_map(static fn (RegionFigure $region): array => [$region->name, $region->organizations], $figures->leadingRegions), 1, 0);

        Expect::same(array_map(intval(...), Vocabulary::rows($table)), [...$byRegion, self::ELSEWHERE => $figures->otherLocatedOrganizations]);
    }

    private function myFigures(): FiguresResponse
    {
        $figures = $this->application->consultFigures(new ConsultFigures($this->application->signedIn(), $this->application->now()));

        return Expect::present($figures, sprintf('The figures were expected, got: %s', $this->application->refusal()?->getMessage()));
    }

    private function factsOf(string $name, string $presence, string $location, int $revision): OrganizationFactsChanged
    {
        return new OrganizationFactsChanged($this->scenario->meAsProspector()->accountId->value, $this->scenario->idOf($name), $revision, 'présente' === $presence, 'géolocalisée' === $location, [], null, null, $this->application->now());
    }

    private function aFactOfAnotherOrganization(): OrganizationFact
    {
        return new OrganizationFact($this->scenario->meAsProspector()->accountId, new OrganizationId($this->application->newIdentity()), 1, true, false);
    }

    private function noteACallFrom(string $organization): void
    {
        $this->application->dispatch(new NoteOrganizationExchange(
            prospectorId: $this->application->signedIn(),
            id: $this->application->newIdentity(),
            organizationId: $this->scenario->idOf($organization),
            personId: null,
            channel: Vocabulary::channelOfAnExchange('un appel'),
            direction: Vocabulary::direction('reçu'),
            occurredAt: $this->application->now(),
            text: null,
            missed: false,
            executedAt: $this->application->now(),
        ));
        Expect::that(null === $this->application->refusal(), sprintf('The call was expected to be noted, got: %s', $this->application->refusal()?->getMessage()));
    }

    private function startProspecting(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->startProspectingIn($values['raison sociale'], $values['ville']);
    }

    private function startProspectingIn(?string $corporateName, ?string $city): void
    {
        $id = $this->application->newIdentity();
        $this->application->dispatch(new StartProspecting(
            prospectorId: $this->application->signedIn(),
            id: $id,
            corporateName: $corporateName,
            form: null,
            type: null,
            email: null,
            phoneNumber: null,
            language: null,
            street: null,
            postalCode: null,
            city: $city,
            country: null,
            observations: null,
            holdingId: null,
            executedAt: $this->application->now(),
        ));
        $this->scenario->remember((string) $corporateName, $id);
    }
}
