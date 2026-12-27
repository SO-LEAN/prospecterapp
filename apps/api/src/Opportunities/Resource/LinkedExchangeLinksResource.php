<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class LinkedExchangeLinksResource
{
    public function __construct(
        #[OA\Property(description: 'The exchange')]
        public LinkResource $self,
        #[OA\Property(description: 'Take it off the opportunity\'s timeline', nullable: false)]
        #[Offers('api_opportunities_unlink_exchange')]
        public ?LinkResource $unlink = null,
    ) {
    }
}
