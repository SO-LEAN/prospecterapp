<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

enum BookingPageIntent
{
    case OpenBooking;
    case CloseBooking;
    case ChangeBookingLink;
}
