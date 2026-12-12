<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline;

/**
 * A stage of the pipeline: how many open opportunities it holds, what they are worth, and a slice of them.
 */
final readonly class PipelineStage
{
    /**
     * @param string                      $stage           `discovery`, `qualification`, `proposal`, `clientInterviews`
     *                                                     or `negotiation`
     * @param int                         $estimatedAmount the sum of its opportunities' estimated amounts, in euro cents
     * @param list<OpportunityInPipeline> $opportunities
     * @param string|null                 $next            the last opportunity shown, when more follow it
     */
    public function __construct(
        public string $stage,
        public int $count,
        public int $estimatedAmount,
        public array $opportunities,
        public ?string $next,
    ) {
    }
}
