<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

final readonly class OrganizationToFollowUpLinksResource
{
    public function __construct(
        #[OA\Property(description: 'Its page')]
        public LinkResource $organization,
    ) {
    }
}
