<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

final readonly class OrganizationOfContactLinksResource
{
    public function __construct(
        #[OA\Property(description: 'The organization, GET /api/organizations/{id}')]
        public LinkResource $self,
    ) {
    }
}
