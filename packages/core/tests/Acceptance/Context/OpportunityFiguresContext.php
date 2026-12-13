<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Reporting\Application\ConsultFigures\ConsultFigures;
use Prospecter\Core\Reporting\Application\ConsultFigures\LossReasonFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\OpportunityFigures;
use Prospecter\Core\Reporting\Application\ConsultFigures\StageFigure;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFigures;
use Prospecter\Core\Sales\Application\Opportunity\EraseOpportunity\EraseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunity\LoseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\MoveOpportunity\MoveOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity\OpenOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\WinOpportunity\WinOpportunity;
use Tests\Core\Acceptance\Expect;

/**
 * What an account's opportunities teach its members, as Reporting counts it from the facts Sales publishes: how many
 * are won, the time they spend in each stage, and why they are lost.
 */
final class OpportunityFiguresContext implements Context
{
    use SharesTheScenario;

    private const string ORGANIZATION = 'Safran SA';
    private const array STAGES = [
        'Découverte' => 'discovery',
        'Qualification' => 'qualification',
        'Proposition' => 'proposal',
        'Entretiens client' => 'clientInterviews',
        'Négociation' => 'negotiation',
    ];
    private const array LOSS_REASONS = ['le prix' => 'price', 'le timing' => 'timing'];
    private const string ANOTHER_STAGE = 'qualification';
    private const string A_REASON = 'other';

    private ?OpportunityFigures $figures = null;
    private ?OpportunityFigures $before = null;
    private int $closed = 0;

    #[Given(':won opportunités gagnées, :lost perdues et :open ouvertes')]
    public function opportunitiesWonLostAndOpen(int $won, int $lost, int $open): void
    {
        for ($opportunity = 0; $opportunity < $won; ++$opportunity) {
            $this->win($this->open());
        }

        for ($opportunity = 0; $opportunity < $lost; ++$opportunity) {
            $this->lose($this->open(), self::A_REASON);
        }

        for ($opportunity = 0; $opportunity < $open; ++$opportunity) {
            $this->open();
        }

        $this->closed += $won + $lost;
    }

    #[Given('une opportunité restée :first jours en :stage et une autre :second jours')]
    public function twoOpportunitiesStayedInTheStage(int $first, string $stage, int $second): void
    {
        $this->stayIn(self::STAGES[$stage], $first);
        $this->stayIn(self::STAGES[$stage], $second);
    }

    #[Given('une opportunité passée de :from à :to')]
    public function anOpportunityMovedFromTo(string $from, string $to): void
    {
        $id = $this->open();
        if (self::STAGES['Découverte'] !== self::STAGES[$from]) {
            $this->move($id, self::STAGES[$from]);
        }
        $this->later(1);
        $this->move($id, self::STAGES[$to]);
        $this->later(1);
        $this->win($id);
    }

    #[Given(':price opportunités perdues pour le prix et :timing pour le timing')]
    public function opportunitiesLostForThePriceAndTheTiming(int $price, int $timing): void
    {
        for ($opportunity = 0; $opportunity < $price; ++$opportunity) {
            $this->lose($this->open(), self::LOSS_REASONS['le prix']);
        }

        for ($opportunity = 0; $opportunity < $timing; ++$opportunity) {
            $this->lose($this->open(), self::LOSS_REASONS['le timing']);
        }
    }

    #[Given('une opportunité gagnée, puis effacée')]
    public function anOpportunityWonThenErased(): void
    {
        $id = $this->open();
        $this->win($id);
        $this->application->dispatch(new EraseOpportunity($this->scenario->me()->id()->value, $id, $this->application->now()));
        $this->expectAccepted('erased');
    }

    #[When('je consulte les chiffres')]
    public function iViewTheFigures(): void
    {
        $this->figures = $this->myOpportunityFigures();
    }

    #[Then('le taux de transformation est de :rate %')]
    public function theConversionRateIs(int $rate): void
    {
        Expect::same($rate, $this->figures()->conversionRate);
    }

    #[Then('les opportunités ouvertes n\'y comptent pas')]
    public function theOpenOpportunitiesDoNotCount(): void
    {
        Expect::same($this->closed, $this->figures()->won + $this->figures()->lost);
    }

    #[Then('le temps moyen en :stage est de :days jours')]
    public function theAverageTimeInTheStageIs(string $stage, float $days): void
    {
        Expect::same($days, $this->stage(self::STAGES[$stage])->averageDays);
    }

    #[Then('elle ne compte pas dans le temps moyen en :stage')]
    public function itDoesNotCountInTheAverageTimeOf(string $stage): void
    {
        $figure = $this->stage(self::STAGES[$stage], $this->myOpportunityFigures());

        Expect::same([0, null], [$figure->passages, $figure->averageDays]);
    }

    #[Then('les raisons de perte sont le prix :price fois, le timing :timing fois')]
    public function theLossReasonsAre(int $price, int $timing): void
    {
        Expect::same(
            [['price', $price], ['timing', $timing]],
            array_map(static fn (LossReasonFigure $reason): array => [$reason->reason, $reason->opportunities], $this->figures()->lossReasons),
        );
    }

    #[Then('elle ne compte plus')]
    public function itCountsNoMore(): void
    {
        Expect::same([0, 0, null], [$this->figures()->won, $this->figures()->lost, $this->figures()->conversionRate]);
    }

    #[When('l\'exploitation recalcule les chiffres')]
    public function theOperationsRebuildTheFigures(): void
    {
        $this->before = $this->myOpportunityFigures();
        $this->application->dispatch(new RebuildFigures());
        $this->expectAccepted('rebuilt');
    }

    #[Then('les chiffres des opportunités sont les mêmes qu\'avant')]
    public function theOpportunityFiguresAreTheSameAsBefore(): void
    {
        $before = Expect::present($this->before, 'The figures were expected to be read before the rebuild');
        Expect::that(0 < $before->won && [] !== $before->lossReasons, 'The figures were expected to count opportunities before the rebuild');

        Expect::same(serialize($before), serialize($this->myOpportunityFigures()));
    }

    private function stayIn(string $stage, int $days): void
    {
        $start = $this->application->now();
        $id = $this->open();
        if (self::STAGES['Découverte'] !== $stage) {
            $this->move($id, $stage);
        }
        $this->later($days);
        $this->move($id, self::ANOTHER_STAGE === $stage ? self::STAGES['Proposition'] : self::ANOTHER_STAGE);
        $this->application->itIs($start);
    }

    private function open(): string
    {
        $id = $this->application->newIdentity();
        $this->application->dispatch(new OpenOpportunity(
            memberId: $this->scenario->me()->id()->value,
            opportunityId: $id,
            name: 'Mission '.$id,
            organizationId: $this->scenario->idOf(self::ORGANIZATION),
            exchangeId: null,
            endClientId: null,
            interlocutorId: null,
            dailyRate: null,
            startsOn: null,
            days: null,
            executedAt: $this->application->now(),
        ));
        $this->expectAccepted('opened');

        return $id;
    }

    private function move(string $id, string $stage): void
    {
        $this->application->dispatch(new MoveOpportunity(memberId: $this->scenario->me()->id()->value, opportunityId: $id, stage: $stage, executedAt: $this->application->now()));
        $this->expectAccepted('moved');
    }

    private function win(string $id): void
    {
        $this->application->dispatch(new WinOpportunity($this->scenario->me()->id()->value, $id, $this->application->now()));
        $this->expectAccepted('won');
    }

    private function lose(string $id, string $reason): void
    {
        $this->application->dispatch(new LoseOpportunity($this->scenario->me()->id()->value, $id, $reason, null, $this->application->now()));
        $this->expectAccepted('lost');
    }

    private function later(int $days): void
    {
        $this->application->itIs($this->application->now()->modify(sprintf('+%d days', $days)));
    }

    private function expectAccepted(string $what): void
    {
        Expect::that(null === $this->application->refusal(), sprintf('The opportunity was expected to be %s, got: %s', $what, $this->application->refusal()?->getMessage()));
    }

    private function figures(): OpportunityFigures
    {
        return Expect::present($this->figures, 'The figures were expected to be viewed');
    }

    private function stage(string $stage, ?OpportunityFigures $figures = null): StageFigure
    {
        $stages = ($figures ?? $this->figures())->stages;

        return Expect::present(array_find($stages, static fn (StageFigure $figure): bool => $figure->stage === $stage), sprintf('No figure of the stage "%s"', $stage));
    }

    private function myOpportunityFigures(): OpportunityFigures
    {
        $figures = $this->application->consultFigures(new ConsultFigures($this->application->signedIn(), $this->application->now()));

        return Expect::present($figures, sprintf('The figures were expected, got: %s', $this->application->refusal()?->getMessage()))->opportunities;
    }
}
