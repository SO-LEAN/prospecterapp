<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewPipeline;

use Prospecter\Core\Sales\Application\Opportunity\OpenOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;

/**
 * The member's open opportunities, in each stage of the sales pipeline, in order.
 */
final readonly class Pipeline
{
    /**
     * @param list<PipelineStage> $stages
     */
    private function __construct(
        public array $stages,
        private OpenOpportunities $open,
    ) {
    }

    /**
     * @param string|null $after the last opportunity of a stage the member has read: that stage goes on after it
     */
    public static function of(OpenOpportunities $open, ?string $after): self
    {
        return new self(array_map(static fn (OpportunityStage $stage): PipelineStage => PipelineStage::of($stage, $open->opportunities, $after), OpportunityStage::cases()), $open);
    }

    public function daysAsleepAt(OpportunitySheet $opportunity, \DateTimeImmutable $at): ?int
    {
        return $this->open->daysAsleepAt($opportunity, $at);
    }
}
