<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class SleepingOpportunitiesResource
{
    /**
     * @param list<SleepingOpportunityResource> $items
     */
    public function __construct(
        #[OA\Property(description: 'The days without activity after which an open opportunity sleeps')]
        public int $asleepAfterDays,
        public array $items,
        #[SerializedName('_links')]
        public SleepingOpportunitiesLinksResource $links,
    ) {
    }
}
