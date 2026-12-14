<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/** An opportunity of one of an exchange's organizations, and whether its timeline shows the exchange. */
final readonly class ExchangeOpportunityResource
{
    public function __construct(
        public string $id,
        public string $name,
        #[OA\Property(description: 'How it was closed; null while it is open', enum: ['won', 'lost'])]
        public ?string $outcome,
        #[OA\Property(description: 'Its timeline shows the exchange')]
        public bool $linked,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public ExchangeOpportunityLinksResource $links,
    ) {
    }
}
