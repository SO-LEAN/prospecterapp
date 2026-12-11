<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/** A stage of the pipeline: its open opportunities, the last entered first, twenty at a time. */
final readonly class PipelineStageResource
{
    /**
     * @param list<PipelineOpportunityResource> $opportunities
     */
    public function __construct(
        #[OA\Property(enum: OpportunityResource::STAGES)]
        public string $stage,
        #[OA\Property(description: 'How many open opportunities it holds')]
        public int $count,
        #[OA\Property(description: 'The sum of their estimated amounts, in euro cents')]
        public int $estimatedAmount,
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: PipelineOpportunityResource::class)))]
        public array $opportunities,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public PipelineStageLinksResource $links,
    ) {
    }
}
