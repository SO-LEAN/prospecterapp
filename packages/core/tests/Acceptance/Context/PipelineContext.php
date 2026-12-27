<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Sales\Application\Opportunity\MoveOpportunity\MoveOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity\OpenOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\ViewPipeline\Pipeline;
use Prospecter\Core\Sales\Application\Opportunity\ViewPipeline\PipelineStage;
use Prospecter\Core\Sales\Application\Opportunity\ViewPipeline\ViewPipeline;
use Tests\Core\Acceptance\Expect;

/**
 * The member's pipeline: their open opportunities, stage by stage (ADR 0263).
 */
final class PipelineContext implements Context
{
    use SharesTheScenario;

    private const array STAGES = [
        'discovery' => 'Découverte',
        'qualification' => 'Qualification',
        'proposal' => 'Proposition',
        'clientInterviews' => 'Entretiens client',
        'negotiation' => 'Négociation',
    ];
    private const int CENTS = 100;

    private ?Pipeline $pipeline = null;
    private ?ViewPipeline $asked = null;

    #[Given(':count opportunités avec :organization à l\'étape :stage')]
    public function opportunitiesAtTheStage(int $count, string $organization, string $stage): void
    {
        $this->openOneMinuteApartAtTheStage($count, $organization, $stage, null);
    }

    #[Given(':count opportunités avec :organization à l\'étape :stage, d\'un TJM de :dailyRate € sur un jour')]
    public function opportunitiesAtTheStageWorth(int $count, string $organization, string $stage, int $dailyRate): void
    {
        $this->openOneMinuteApartAtTheStage($count, $organization, $stage, $dailyRate * self::CENTS);
    }

    private function openOneMinuteApartAtTheStage(int $count, string $organization, string $stage, ?int $dailyRate): void
    {
        $member = $this->scenario->me()->id()->value;

        for ($rank = 1; $rank <= $count; ++$rank) {
            $this->application->itIs($this->application->now()->modify('+1 minute'));
            $id = $this->application->newIdentity();
            $this->application->dispatch(new OpenOpportunity(memberId: $member, opportunityId: $id, name: 'Opportunité '.$rank, organizationId: $this->scenario->idOf($organization), exchangeId: null, endClientId: null, interlocutorId: null, dailyRate: $dailyRate, startsOn: null, days: null === $dailyRate ? null : 1, executedAt: $this->application->now()));
            $this->application->dispatch(new MoveOpportunity(memberId: $member, opportunityId: $id, stage: (string) array_search($stage, self::STAGES, true), executedAt: $this->application->now()));
        }
    }

    #[When('je consulte mon pipeline')]
    public function iViewMyPipeline(): void
    {
        $this->view(new ViewPipeline($this->scenario->me()->id()->value, $this->application->readingNow()));
    }

    #[When('je consulte la suite de l\'étape :stage')]
    public function iViewTheRestOfTheStage(string $stage): void
    {
        $this->iViewMyPipeline();
        $this->view(new ViewPipeline(
            memberId: $this->scenario->me()->id()->value,
            at: $this->application->readingNow(),
            after: $this->stageNamed($stage)->next,
        ));
    }

    private function view(ViewPipeline $query): void
    {
        $this->asked = $query;
        $this->pipeline = $this->application->viewPipeline($query);
    }

    #[Then('l\'étape :stage n\'a pas de suite')]
    public function theStageHasNoRest(string $stage): void
    {
        Expect::same(null, $this->stageNamed($stage)->next);
    }

    #[When('un prospecteur de :account consulte son pipeline')]
    public function aProspectorOfViewsTheirPipeline(string $account): void
    {
        $prospector = $this->scenario->aMemberOf('le prospecteur de '.$account, $account, Role::User, Role::Prospector)->id()->value;
        $this->view(new ViewPipeline($prospector, $this->application->readingNow()));
    }

    #[Then('il montre les étapes :')]
    public function itShowsTheStages(TableNode $table): void
    {
        $shown = array_map(static fn (PipelineStage $stage): array => [
            'étape' => self::STAGES[$stage->stage],
            'nombre' => (string) $stage->count,
            'montant estimé' => ($stage->estimatedAmount / self::CENTS).' €',
            'opportunités' => implode(', ', array_map(static fn (OpportunitySheet $opportunity): string => $opportunity->name, $stage->opportunities)),
        ], $this->viewedPipeline()->stages);

        Expect::same($table->getColumnsHash(), $shown);
    }

    #[Then('l\'étape :stage montre :')]
    public function theStageShows(string $stage, TableNode $table): void
    {
        $expected = array_map(fn (array $row): array => isset($row['interlocuteur']) ? array_replace($row, ['interlocuteur' => $this->scenario->personIdOf($row['interlocuteur'])]) : $row, $table->getColumnsHash());
        $at = ($this->asked ?? throw new \LogicException('The pipeline was not asked'))->at;
        $shown = array_map(fn (OpportunitySheet $opportunity): array => [
            'nom' => $opportunity->name,
            'organisation' => $this->scenario->organizationNameOf($opportunity->organizationId),
            'interlocuteur' => $opportunity->interlocutorId,
            'TJM' => null === $opportunity->dailyRate ? null : intdiv($opportunity->dailyRate, self::CENTS).' €',
            'jours dans l\'étape' => (string) $opportunity->daysInStageAt($at),
            'dort depuis' => (string) $this->viewedPipeline()->daysAsleepAt($opportunity, $at),
        ], $this->stageNamed($stage)->opportunities);

        Expect::same($expected, array_map(static fn (array $row): array => array_intersect_key($row, $expected[0] ?? []), $shown));
    }

    #[Then('dans mon pipeline, :opportunity permet :intents')]
    public function inMyPipelineItAllows(string $opportunity, string $intents): void
    {
        $opportunities = array_merge(...array_map(static fn (PipelineStage $stage): array => $stage->opportunities, $this->viewedPipeline()->stages));
        $shown = Expect::present(array_find($opportunities, static fn (OpportunitySheet $shown): bool => $shown->name === $opportunity), sprintf('No opportunity "%s"', $opportunity));

        Expect::same(explode(', ', $intents), $shown->possibleIntents);
    }

    #[Then('l\'étape :stage en montre :shown, en compte :count et donne un lien vers la suite')]
    public function theStageShowsCountsAndLinksTheRest(string $stage, int $shown, int $count): void
    {
        $pipelineStage = $this->stageNamed($stage);

        Expect::same([$shown, $count, array_last($pipelineStage->opportunities)?->id], [count($pipelineStage->opportunities), $pipelineStage->count, $pipelineStage->next]);
    }

    #[Then('l\'étape :stage en compte :count, pour un montant estimé de :amount €')]
    public function theStageCountsAndSums(string $stage, int $count, int $amount): void
    {
        $pipelineStage = $this->stageNamed($stage);

        Expect::same([$count, $amount * self::CENTS], [$pipelineStage->count, $pipelineStage->estimatedAmount]);
    }

    private function stageNamed(string $label): PipelineStage
    {
        $stage = array_search($label, self::STAGES, true);

        return Expect::present(array_find($this->viewedPipeline()->stages, static fn (PipelineStage $shown): bool => $shown->stage === $stage), sprintf('No stage "%s"', $label));
    }

    private function viewedPipeline(): Pipeline
    {
        return $this->pipeline ?? throw new \LogicException(sprintf('The pipeline was not read: %s', $this->application->refusal()?->getMessage()));
    }
}
