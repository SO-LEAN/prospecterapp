<?php

declare(strict_types=1);

namespace App\Booking\Resource;

use App\Shared\Resource\ImageResource;

final readonly class PublicHostResource
{
    public function __construct(
        public ?string $firstName,
        public ?string $lastName,
        public ?ImageResource $picture,
        public ?string $organization,
        public ?ImageResource $organizationLogo,
    ) {
    }
}
