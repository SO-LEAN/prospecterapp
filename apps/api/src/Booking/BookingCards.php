<?php

declare(strict_types=1);

namespace App\Booking;

interface BookingCards
{
    /**
     * @return string the public address of the card's picture, which changes with what the card shows
     */
    public function urlOf(BookingCard $card): string;
}
