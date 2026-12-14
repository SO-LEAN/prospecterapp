<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class ExchangeOpportunityLinksResource
{
    public function __construct(
        #[OA\Property(description: 'The opportunity')]
        public LinkResource $self,
        #[OA\Property(description: 'Link the exchange to its timeline, while it does not show it', nullable: false)]
        #[Offers('api_opportunities_link_exchange')]
        public ?LinkResource $link = null,
        #[OA\Property(description: 'Take the exchange off its timeline, while it shows it', nullable: false)]
        #[Offers('api_opportunities_unlink_exchange')]
        public ?LinkResource $unlink = null,
    ) {
    }
}
