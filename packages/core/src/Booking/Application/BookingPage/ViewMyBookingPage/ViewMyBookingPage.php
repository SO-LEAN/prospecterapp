<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\ViewMyBookingPage;

final readonly class ViewMyBookingPage
{
    /**
     * @param string $timeZone the IANA name of the reader's clock
     */
    public function __construct(
        public string $memberId,
        public string $timeZone,
        public \DateTimeImmutable $at,
    ) {
    }
}
