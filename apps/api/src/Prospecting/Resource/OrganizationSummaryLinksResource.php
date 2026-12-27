<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class OrganizationSummaryLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(nullable: false, description: 'Attach a person my account prospects. Offered only with the right to manage personal data')]
        #[Offers('api_organizations_add_contact')]
        public ?LinkResource $addContact = null,
    ) {
    }
}
