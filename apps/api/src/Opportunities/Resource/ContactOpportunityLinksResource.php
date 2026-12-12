<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

/**
 * What a contact's sheet offers about the opportunities, which Sales keeps (ADR 0263). The contact's composition copies
 * them into `ContactLinksResource`.
 */
final readonly class ContactOpportunityLinksResource
{
    public function __construct(
        public ?LinkResource $opportunities = null,
        #[Offers('api_opportunities_open')]
        public ?LinkResource $openOpportunity = null,
    ) {
    }
}
