<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class TaggedOrganizationListLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'Start prospecting an organization')]
        #[Offers('api_organizations_start_prospecting')]
        public LinkResource $startProspecting,
        #[OA\Property(nullable: false, description: 'The next slice, absent when this one is the last')]
        public ?LinkResource $next = null,
    ) {
    }
}
