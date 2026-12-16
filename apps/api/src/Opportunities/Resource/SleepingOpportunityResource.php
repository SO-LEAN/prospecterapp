<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/** An open opportunity that sleeps: nothing happened to it for a while, and no exchange linked to it is to come. */
final readonly class SleepingOpportunityResource
{
    public function __construct(
        public string $id,
        public string $name,
        public DealPartyResource $organization,
        #[OA\Property(description: 'The stage it reached: `discovery`, `qualification`, `proposal`, `clientInterviews` or `negotiation`')]
        public string $stage,
        #[OA\Property(description: 'The days since its last activity, on the reader\'s calendar: its opening, a move, a revision, or a linked exchange')]
        public int $daysAsleep,
        #[SerializedName('_links')]
        public SleepingOpportunityLinksResource $links,
    ) {
    }
}
