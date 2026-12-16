<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities\ConsultSleepingOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities\SleepingOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities\SleepingOpportunity;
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

    private ?SleepingOpportunities $sleeping = null;

    #[When('je consulte les opportunités qui dorment')]
    public function iConsultTheSleepingOpportunities(): void
    {
        $this->sleeping = $this->application->consultSleepingOpportunities(new ConsultSleepingOpportunities($this->scenario->me()->id()->value, $this->application->readingNow()));
    }

    #[When('je consulte les opportunités qui dorment depuis plus de :days jours')]
    public function iConsultTheOpportunitiesSleepingForMoreThan(int $days): void
    {
        $this->sleeping = $this->application->consultSleepingOpportunities(new ConsultSleepingOpportunities($this->scenario->me()->id()->value, $this->application->readingNow(), $days));
    }

    #[Then('les opportunités qui dorment sont :')]
    public function theSleepingOpportunitiesAre(TableNode $table): void
    {
        $shown = array_map(fn (SleepingOpportunity $opportunity): array => [
            'nom' => $opportunity->name,
            'organisation' => $this->scenario->organizationNameOf($opportunity->organizationId),
            'étape' => self::STAGES[$opportunity->stage],
            'jours sans activité' => (string) $opportunity->daysAsleep,
        ], $this->consulted()->opportunities);
        $expected = $table->getColumnsHash();

        Expect::same($expected, array_map(static fn (array $row): array => array_intersect_key($row, $expected[0] ?? []), $shown));
    }

    #[Then('aucune opportunité ne dort')]
    public function noOpportunitySleeps(): void
    {
        Expect::same([], $this->consulted()->opportunities);
    }

    private function consulted(): SleepingOpportunities
    {
        return $this->sleeping ?? throw new \LogicException(sprintf('The sleeping opportunities were not read: %s', $this->application->refusal()?->getMessage()));
    }
}
