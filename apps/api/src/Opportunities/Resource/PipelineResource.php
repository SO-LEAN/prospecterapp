<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class PipelineResource
{
    /**
     * @param list<PipelineStageResource> $stages
     */
    public function __construct(
        #[OA\Property(description: 'The five stages, in order', type: 'array', items: new OA\Items(ref: new Model(type: PipelineStageResource::class)))]
        public array $stages,
        #[SerializedName('_links')]
        public PipelineLinksResource $links,
    ) {
    }
}
