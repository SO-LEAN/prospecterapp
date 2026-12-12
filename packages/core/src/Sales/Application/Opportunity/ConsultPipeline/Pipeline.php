<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline;

/**
 * The member's open opportunities, in each stage of the sales pipeline, in order.
 */
final readonly class Pipeline
{
    /**
     * @param list<PipelineStage> $stages
     */
    public function __construct(public array $stages)
    {
    }
}
