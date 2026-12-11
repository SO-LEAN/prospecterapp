<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/** An open opportunity on its stage's column. */
final readonly class PipelineOpportunityResource
{
    public function __construct(
        public string $id,
        public string $name,
        public DealPartyResource $organization,
        public ?OpportunityInterlocutorResource $interlocutor,
        #[OA\Property(description: 'The daily rate, in euro cents')]
        public ?int $dailyRate,
        #[OA\Property(description: 'The daily rate times the days, in euro cents')]
        public ?int $estimatedAmount,
        #[OA\Property(description: 'The days since it entered its stage, on the reader\'s calendar')]
        public int $daysInStage,
        #[SerializedName('_links')]
        public PipelineOpportunityLinksResource $links,
    ) {
    }
}
