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
use App\Shared\Links;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\ConsultPipeline;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\KeptPipeline;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\OpportunityInPipeline;
use Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline\PipelineStage;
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
        private QueryHandler $consultPipeline,
        private PersonsOfAViewComposition $personsOfAView,
        private Links $links,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param ?string $timeZone the reader's time zone, which counts the days in a stage; UTC when null
     * @param ?string $after    the last opportunity a stage showed: that stage continues after it
     */
    public function read(string $reader, ?string $timeZone, ?string $after = null): PipelineResource
    {
        $kept = new KeptPipeline();
        $this->consultPipeline->__invoke(new ConsultPipeline($reader, $this->clock->now()->setTimezone(new \DateTimeZone($timeZone ?? self::NO_CLOCK)), $after), $kept);
        $stages = $kept->pipeline->stages ?? [];
        $interlocutors = $this->personsOfAView->shownTo($reader, self::interlocutorsOf($stages))->contacts;

        return new PipelineResource(
            array_map(fn (PipelineStage $stage): PipelineStageResource => $this->stageOf($stage, $interlocutors, $timeZone), $stages),
            new PipelineLinksResource($this->links->to('api_pipeline')),
        );
    }

    /**
     * @param array<string, PersonCard> $interlocutors by person id
     * @param ?string                    $timeZone      the reader's, which the next opportunities are read on too
     */
    private function stageOf(PipelineStage $stage, array $interlocutors, ?string $timeZone): PipelineStageResource
    {
        return new PipelineStageResource(
            $stage->stage,
            $stage->count,
            $stage->estimatedAmount,
            array_map(fn (OpportunityInPipeline $opportunity): PipelineOpportunityResource => new PipelineOpportunityResource(
                $opportunity->id,
                $opportunity->name,
                new DealPartyResource($opportunity->organizationId, $opportunity->organizationName),
                OpportunityComposition::interlocutor($opportunity->interlocutorId, $interlocutors),
                $opportunity->dailyRate,
                $opportunity->estimatedAmount,
                $opportunity->daysInStage,
                new PipelineOpportunityLinksResource($this->links->to('api_opportunities_show', ['id' => $opportunity->id])),
            ), $stage->opportunities),
            new PipelineStageLinksResource(null === $stage->next ? null : $this->links->to('api_pipeline', array_filter(['after' => $stage->next, 'timeZone' => $timeZone]))),
        );
    }

    /**
     * @param list<PipelineStage> $stages
     *
     * @return list<string>
     */
    private static function interlocutorsOf(array $stages): array
    {
        $opportunities = array_merge(...array_map(static fn (PipelineStage $stage): array => $stage->opportunities, $stages));

        return array_values(array_filter(array_map(static fn (OpportunityInPipeline $opportunity): ?string => $opportunity->interlocutorId, $opportunities)));
    }
}
