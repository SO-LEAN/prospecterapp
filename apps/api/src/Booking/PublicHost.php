<?php

declare(strict_types=1);

namespace App\Booking;

/**
 * Who a booker meets: the host's name and picture from PersonalData, and their account's organization and logo from
 * Accounts (ADR 0153).
 */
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
