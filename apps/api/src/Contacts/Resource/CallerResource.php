<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Prospecting\Resource\OrganizationResource;

final readonly class CallerResource
{
    /**
     * @param list<OrganizationResource>  $organizations
     * @param list<ContactInListResource> $contacts
     */
    public function __construct(
        public array $organizations,
        public array $contacts,
    ) {
    }
}
