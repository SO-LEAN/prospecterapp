<?php

declare(strict_types=1);

namespace App\Booking;

final readonly class PublicHost
{
    public function __construct(
        public ?string $firstName,
        public ?string $lastName,
        public ?string $pictureUrl,
        public ?string $organization,
        public ?string $organizationLogoUrl,
    ) {
    }
}
