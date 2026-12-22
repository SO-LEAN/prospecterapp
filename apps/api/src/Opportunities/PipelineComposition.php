<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Contacts\PersonsOfAViewComposition;
use App\Opportunities\Resource\DealPartyResource;
use App\Opportunities\Resource\PipelineLinksResource;
use App\Opportunities\Resource\PipelineOpportunityLinksResource;
use App\Opportunities\Resource\PipelineOpportunityResource;
use App\Opportunities\Resource\PipelineResource;
use App\Opportunities\Resource\PipelineStageLinksResource;
use App\Opportunities\Resource\PipelineStageResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\ViewPipeline\KeptPipeline;
use Prospecter\Core\Sales\Application\Opportunity\ViewPipeline\PipelineStage;
use Prospecter\Core\Sales\Application\Opportunity\ViewPipeline\ViewPipeline;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes the member's pipeline (ADR 0217, 0263). Sales sorts, counts and sums each stage's open opportunities.
 * PersonalData names their interlocutors (`PersonsOfAViewComposition`).
 */
final readonly class PipelineComposition
{
    private const string NO_CLOCK = 'UTC';

    public function __construct(
        #[Target]
        private QueryHandler $viewPipeline,
        private PersonsOfAViewComposition $personsOfAView,
        private OrganizationNames $organizationNames,
        private Links $links,
        private IntentLinks $intentLinks,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param ?string $timeZone the reader's time zone, which counts the days in a stage; UTC when null
     * @param ?string $after    the last opportunity a stage showed: that stage continues after it
     */
    public function read(User $reader, ?string $timeZone, ?string $after = null): PipelineResource
    {
        $asked = new ViewPipeline($reader->memberId(), $this->clock->now()->setTimezone(new \DateTimeZone($timeZone ?? self::NO_CLOCK)), $after);
        $kept = new KeptPipeline();
        $this->viewPipeline->__invoke($asked, $kept);
        $pipeline = $kept->pipeline;
        $stages = $pipeline->stages ?? [];
        $opportunities = array_merge(...array_map(static fn (PipelineStage $stage): array => $stage->opportunities, $stages));
        $names = $this->organizationNames->of($reader->accountId(), array_map(static fn (OpportunitySheet $opportunity): string => $opportunity->organizationId, $opportunities));
        $interlocutors = $this->personsOfAView->shownTo($reader->memberId(), self::interlocutorsOf($opportunities))->contacts;
        $card = fn (OpportunitySheet $opportunity): PipelineOpportunityResource => new PipelineOpportunityResource(
            $opportunity->id,
            $opportunity->name,
            new DealPartyResource($opportunity->organizationId, $names[$opportunity->organizationId] ?? null),
            OpportunityComposition::interlocutor($opportunity->interlocutorId, $interlocutors),
            $opportunity->dailyRate,
            $opportunity->estimatedAmount,
            $opportunity->daysInStageAt($asked->at),
            $pipeline?->daysAsleepAt($opportunity, $asked->at),
            $this->linksOf($opportunity),
        );

        return new PipelineResource(
            array_map(fn (PipelineStage $stage): PipelineStageResource => $this->stageOf($stage, $card, $timeZone), $stages),
            new PipelineLinksResource($this->links->to('api_pipeline')),
        );
    }

    /**
     * @param \Closure(OpportunitySheet): PipelineOpportunityResource $card
     * @param ?string                                                 $timeZone the reader's, which the next opportunities are read on too
     */
    private function stageOf(PipelineStage $stage, \Closure $card, ?string $timeZone): PipelineStageResource
    {
        return new PipelineStageResource(
            $stage->stage,
            $stage->count,
            $stage->estimatedAmount,
            array_map($card, $stage->opportunities),
            new PipelineStageLinksResource(null === $stage->next ? null : $this->links->to('api_pipeline', array_filter(['after' => $stage->next, 'timeZone' => $timeZone]))),
        );
    }

    /**
     * Its own link, and the links of what its state offers now: a card moves, wins and loses it.
     */
    private function linksOf(OpportunitySheet $opportunity): PipelineOpportunityLinksResource
    {
        return new PipelineOpportunityLinksResource(
            self: $this->links->to('api_opportunities_show', ['id' => $opportunity->id]),
            move: $this->offered($opportunity, 'MoveOpportunity', 'api_opportunities_move'),
            win: $this->offered($opportunity, 'WinOpportunity', 'api_opportunities_win'),
            lose: $this->offered($opportunity, 'LoseOpportunity', 'api_opportunities_lose'),
        );
    }

    private function offered(OpportunitySheet $opportunity, string $intent, string $route): ?LinkResource
    {
        return $this->intentLinks->shows($intent, $opportunity->possibleIntents) ? $this->links->to($route, ['id' => $opportunity->id]) : null;
    }

    /**
     * @param list<OpportunitySheet> $opportunities
     *
     * @return list<string>
     */
    private static function interlocutorsOf(array $opportunities): array
    {
        return array_values(array_filter(array_map(static fn (OpportunitySheet $opportunity): ?string => $opportunity->interlocutorId, $opportunities)));
    }
}
