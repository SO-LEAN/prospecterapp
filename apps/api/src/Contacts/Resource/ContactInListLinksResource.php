<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

/**
 * A contact's links in a list: `self`, which reads the contact (ADR 0254).
 */
final readonly class ContactInListLinksResource
{
    public function __construct(
        #[OA\Property(description: 'The contact, GET /api/contacts/{id}')]
        public LinkResource $self,
    ) {
    }
}
