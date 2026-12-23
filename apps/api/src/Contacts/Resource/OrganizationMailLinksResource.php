<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

final readonly class OrganizationMailLinksResource
{
    public function __construct(
        #[Offers('api_organizations_reimport_gmail')]
        public ?LinkResource $reimportGmail = null,
    ) {
    }
}
