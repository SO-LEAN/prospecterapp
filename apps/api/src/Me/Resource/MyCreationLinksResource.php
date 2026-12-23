<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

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
