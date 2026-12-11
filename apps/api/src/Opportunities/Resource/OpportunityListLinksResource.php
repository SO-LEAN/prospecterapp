<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class OpportunityListLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'Open an opportunity')]
        #[Offers('api_opportunities_open')]
        public LinkResource $openOpportunity,
    ) {
    }
}
