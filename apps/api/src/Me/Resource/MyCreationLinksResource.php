<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

/**
 * The creations my roles let me start from anywhere. Each one acts on a collection. My account's composition copies
 * them into `AccountLinksResource` (ADR 0250).
 */
final readonly class MyCreationLinksResource
{
    public function __construct(
        #[Offers('api_organizations_start_prospecting')]
        public ?LinkResource $startProspecting = null,
        #[Offers('api_contacts_collect')]
        public ?LinkResource $collect = null,
        #[Offers('api_campaigns_prepare')]
        public ?LinkResource $prepare = null,
    ) {
    }
}
