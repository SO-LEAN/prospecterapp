<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

final readonly class ContactInListLinksResource
{
    public function __construct(
        #[OA\Property(description: 'The contact, GET /api/contacts/{id}')]
        public LinkResource $self,
    ) {
    }
}
