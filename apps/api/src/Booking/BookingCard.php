<?php

declare(strict_types=1);

namespace App\Booking;

/**
 * What a booking link's preview card shows, written for the storage that paints it: the host's name and initials,
 * their organization, the slots' duration and the channels, and the addresses of their picture and of their account's
 * logo in the storage.
 */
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
