<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\StorageEntry;
use App\Shared\Typed;

/**
 * Asks the storage app for a booking card's picture, on its internal entry (`POST /booking-cards`). The storage paints
 * the card once, and gives the same address while the card shows the same.
 */
final readonly class StorageBookingCards implements BookingCards
{
    public function __construct(private StorageEntry $entry)
    {
    }

    public function urlOf(BookingCard $card): string
    {
        $body = json_encode(get_object_vars($card), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        return Typed::string($this->entry->send('POST', '/booking-cards', ['Content-Type' => 'application/json'], $body)->toArray()['url'] ?? null);
    }
}
