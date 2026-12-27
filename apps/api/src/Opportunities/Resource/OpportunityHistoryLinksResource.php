<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

final readonly class OpportunityHistoryLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'The next closed opportunities, with the same filters, when more follow', nullable: false)]
        public ?LinkResource $next = null,
    ) {
    }
}
