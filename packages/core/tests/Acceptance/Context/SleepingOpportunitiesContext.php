<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\RebuildExchangeFacts\RebuildExchangeFacts;
use Prospecter\Core\Sales\Application\Opportunity\ViewSleepingOpportunities\ViewSleepingOpportunities;
use Tests\Core\Acceptance\Expect;

/**
 * The account's open opportunities that sleep: nothing happened to them for a while.
 */
final class SleepingOpportunitiesContext implements Context
{
    use SharesTheScenario;

    private const array STAGES = [
        'discovery' => 'Découverte',
        'qualification' => 'Qualification',
        'proposal' => 'Proposition',
        'clientInterviews' => 'Entretiens client',
        'negotiation' => 'Négociation',
    ];

    private ?OpenOpportunities $open = null;
    private ?ViewSleepingOpportunities $query = null;

    #[Given('les ventes ont perdu les moments des échanges de :account')]
    public function salesLostTheExchangesMomentsOf(string $account): void
    {
        $this->application->database->loseSalesExchangeFactsOf($this->scenario->accountIdOf($account)->value);
    }

    #[When('les moments des échanges des ventes sont reconstruits')]
    public function theSalesExchangesMomentsAreRebuilt(): void
    {
        $this->application->dispatch(new RebuildExchangeFacts(null));
    }

    #[When('les moments des échanges des ventes de :account sont reconstruits')]
    public function theSalesExchangesMomentsOfAreRebuilt(string $account): void
    {
        $this->application->dispatch(new RebuildExchangeFacts($this->scenario->accountIdOf($account)->value));
    }

    #[When('je consulte les opportunités qui dorment')]
    public function iViewTheSleepingOpportunities(): void
    {
        $this->view(new ViewSleepingOpportunities($this->scenario->me()->id()->value, $this->application->readingNow()));
    }

    #[When('je consulte les opportunités qui dorment depuis plus de :days jours')]
    public function iViewTheOpportunitiesSleepingForMoreThan(int $days): void
    {
        $this->view(new ViewSleepingOpportunities($this->scenario->me()->id()->value, $this->application->readingNow(), $days));
    }

    private function view(ViewSleepingOpportunities $query): void
    {
        $this->query = $query;
        $this->open = $this->application->viewSleepingOpportunities($query);
    }

    #[Then('les opportunités qui dorment sont :')]
    public function theSleepingOpportunitiesAre(TableNode $table): void
    {
        $shown = array_map(fn (OpportunitySheet $opportunity): array => [
            'nom' => $opportunity->name,
            'organisation' => $this->scenario->organizationNameOf($opportunity->organizationId),
            'étape' => self::STAGES[$opportunity->stage],
            'jours sans activité' => (string) $this->viewed()->daysAsleepAt($opportunity, $this->asked()->at, $this->asked()->asleepAfterDays),
        ], $this->sleeping());
        $expected = $table->getColumnsHash();

        Expect::same($expected, array_map(static fn (array $row): array => array_intersect_key($row, $expected[0] ?? []), $shown));
    }

    #[Then('aucune opportunité ne dort')]
    public function noOpportunitySleeps(): void
    {
        Expect::same([], $this->sleeping());
    }

    /**
     * @return list<OpportunitySheet>
     */
    private function sleeping(): array
    {
        return $this->viewed()->sleepingAt($this->asked()->at, $this->asked()->asleepAfterDays);
    }

    private function asked(): ViewSleepingOpportunities
    {
        return $this->query ?? throw new \LogicException('The sleeping opportunities were not asked');
    }

    private function viewed(): OpenOpportunities
    {
        return $this->open ?? throw new \LogicException(sprintf('The sleeping opportunities were not read: %s', $this->application->refusal()?->getMessage()));
    }
}
