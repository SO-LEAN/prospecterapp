<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\ConsultPipeline;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\OpportunityInPipeline;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\Pipeline;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\PipelineStage;
use Prospecter\Core\Sales\Application\Opportunity\MoveOpportunity\MoveOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity\OpenOpportunity;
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

    /**
     * Opened one minute apart, the last one first in its stage.
     */
    #[Given(':count opportunités avec :organization à l\'étape :stage')]
    public function opportunitiesAtTheStage(int $count, string $organization, string $stage): void
    {
        $member = $this->scenario->me()->id()->value;

        for ($rank = 1; $rank <= $count; ++$rank) {
            $this->application->itIs($this->application->now()->modify('+1 minute'));
            $id = $this->application->newIdentity();
            $this->application->dispatch(new OpenOpportunity(memberId: $member, opportunityId: $id, name: 'Opportunité '.$rank, organizationId: $this->scenario->idOf($organization), exchangeId: null, endClientId: null, interlocutorId: null, dailyRate: null, startsOn: null, days: null, executedAt: $this->application->now()));
            $this->application->dispatch(new MoveOpportunity(memberId: $member, opportunityId: $id, stage: (string) array_search($stage, self::STAGES, true), executedAt: $this->application->now()));
        }
    }

    #[When('je consulte mon pipeline')]
    public function iConsultMyPipeline(): void
    {
        $this->pipeline = $this->application->consultPipeline(new ConsultPipeline($this->scenario->me()->id()->value, $this->application->readingNow()));
    }

    #[When('je consulte la suite de l\'étape :stage')]
    public function iConsultTheRestOfTheStage(string $stage): void
    {
        $this->iConsultMyPipeline();
        $this->pipeline = $this->application->consultPipeline(new ConsultPipeline(
            memberId: $this->scenario->me()->id()->value,
            at: $this->application->readingNow(),
            after: $this->stageNamed($stage)->next,
        ));
    }

    #[Then('l\'étape :stage n\'a pas de suite')]
    public function theStageHasNoRest(string $stage): void
    {
        Expect::same(null, $this->stageNamed($stage)->next);
    }

    #[When('un prospecteur de :account consulte son pipeline')]
    public function aProspectorOfConsultsTheirPipeline(string $account): void
    {
        $prospector = $this->scenario->aMemberOf('le prospecteur de '.$account, $account, Role::User, Role::Prospector)->id()->value;
        $this->pipeline = $this->application->consultPipeline(new ConsultPipeline($prospector, $this->application->readingNow()));
    }

    #[Then('il montre les étapes :')]
    public function itShowsTheStages(TableNode $table): void
    {
        $shown = array_map(static fn (PipelineStage $stage): array => [
            'étape' => self::STAGES[$stage->stage],
            'nombre' => (string) $stage->count,
            'montant estimé' => ($stage->estimatedAmount / self::CENTS).' €',
            'opportunités' => implode(', ', array_map(static fn (OpportunityInPipeline $opportunity): string => $opportunity->name, $stage->opportunities)),
        ], $this->consultedPipeline()->stages);

        Expect::same($table->getColumnsHash(), $shown);
    }

    #[Then('l\'étape :stage montre :')]
    public function theStageShows(string $stage, TableNode $table): void
    {
        $expected = array_map(fn (array $row): array => isset($row['interlocuteur']) ? array_replace($row, ['interlocuteur' => $this->scenario->personIdOf($row['interlocuteur'])]) : $row, $table->getColumnsHash());
        $shown = array_map(fn (OpportunityInPipeline $opportunity): array => [
            'nom' => $opportunity->name,
            'organisation' => $this->scenario->organizationNameOf($opportunity->organizationId),
            'interlocuteur' => $opportunity->interlocutorId,
            'TJM' => null === $opportunity->dailyRate ? null : intdiv($opportunity->dailyRate, self::CENTS).' €',
            'jours dans l\'étape' => (string) $opportunity->daysInStage,
            'dort depuis' => (string) $opportunity->daysAsleep,
        ], $this->stageNamed($stage)->opportunities);

        Expect::same($expected, array_map(static fn (array $row): array => array_intersect_key($row, $expected[0] ?? []), $shown));
    }

    #[Then('dans mon pipeline, :opportunity permet :intents')]
    public function inMyPipelineItAllows(string $opportunity, string $intents): void
    {
        $opportunities = array_merge(...array_map(static fn (PipelineStage $stage): array => $stage->opportunities, $this->consultedPipeline()->stages));
        $shown = Expect::present(array_find($opportunities, static fn (OpportunityInPipeline $shown): bool => $shown->name === $opportunity), sprintf('No opportunity "%s"', $opportunity));

        Expect::same(explode(', ', $intents), $shown->possibleIntents);
    }

    #[Then('l\'étape :stage en montre :shown, en compte :count et donne un lien vers la suite')]
    public function theStageShowsCountsAndLinksTheRest(string $stage, int $shown, int $count): void
    {
        $pipelineStage = $this->stageNamed($stage);

        Expect::same([$shown, $count, array_last($pipelineStage->opportunities)?->id], [count($pipelineStage->opportunities), $pipelineStage->count, $pipelineStage->next]);
    }

    private function stageNamed(string $label): PipelineStage
    {
        $stage = array_search($label, self::STAGES, true);

        return Expect::present(array_find($this->consultedPipeline()->stages, static fn (PipelineStage $shown): bool => $shown->stage === $stage), sprintf('No stage "%s"', $label));
    }

    private function consultedPipeline(): Pipeline
    {
        return $this->pipeline ?? throw new \LogicException(sprintf('The pipeline was not read: %s', $this->application->refusal()?->getMessage()));
    }
}
