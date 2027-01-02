<?php

declare(strict_types=1);

namespace App\Booking;

/** `language` is the code of the language the host reads, French for a host Accounts no longer knows. */
final readonly class PublicHost
{
    public function __construct(
        public ?string $firstName,
        public ?string $lastName,
        public ?string $pictureUrl,
        public ?string $organization,
        public ?string $organizationLogoUrl,
        public string $language,
    ) {
    }
}
