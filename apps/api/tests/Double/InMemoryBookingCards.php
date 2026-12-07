<?php

declare(strict_types=1);

namespace Tests\App\Double;

use App\Booking\BookingCard;
use App\Booking\BookingCards;
use App\Shared\Typed;

/**
 * The storage's booking cards as the API tests see them: a card's address digests what it shows, as the storage's
 * does. The storage app tests its painting on its own.
 */
final class InMemoryBookingCards implements BookingCards
{
    public function urlOf(BookingCard $card): string
    {
        return sprintf('%s/booking-cards/%s.png', Typed::string($_ENV['STORAGE_PUBLIC_URL']), hash('sha256', serialize($card)));
    }
}
