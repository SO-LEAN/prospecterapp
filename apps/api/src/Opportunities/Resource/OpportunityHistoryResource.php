<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/** A slice of my account's closed opportunities, the last closed first. */
final readonly class OpportunityHistoryResource
{
    /**
     * @param list<OpportunityResource> $items
     */
    public function __construct(
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: OpportunityResource::class)))]
        public array $items,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public OpportunityHistoryLinksResource $links,
    ) {
    }
}
