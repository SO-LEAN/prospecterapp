<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Rule;

use Prospecter\Core\Booking\Domain\Model\BookingPageIntent;

final class BookingPagePossibilities
{
    /**
     * @return list<BookingPageIntent>
     */
    #[\NoDiscard]
    public static function given(bool $open, bool $hasALink): array
    {
        return [
            $open ? BookingPageIntent::CloseBooking : BookingPageIntent::OpenBooking,
            ...($hasALink ? [BookingPageIntent::ChangeBookingLink] : []),
        ];
    }
}
