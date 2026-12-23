<?php

declare(strict_types=1);

namespace App\Booking;

final readonly class BookingCard
{
    public function __construct(
        public string $name,
        public string $initials,
        public string $organization,
        public string $duration,
        public string $channels,
        public ?string $pictureUrl,
        public ?string $logoUrl,
    ) {
    }
}
