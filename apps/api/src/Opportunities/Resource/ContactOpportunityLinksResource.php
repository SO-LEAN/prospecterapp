<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

final readonly class ContactOpportunityLinksResource
{
    public function __construct(
        public ?LinkResource $opportunities = null,
        #[Offers('api_opportunities_open')]
        public ?LinkResource $openOpportunity = null,
    ) {
    }
}
