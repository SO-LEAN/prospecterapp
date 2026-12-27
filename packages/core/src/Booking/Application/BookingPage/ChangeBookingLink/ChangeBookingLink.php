<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\ChangeBookingLink;

final readonly class ChangeBookingLink
{
    /**
     * @param string $drawnCode 22 random base-62 characters
     */
    public function __construct(
        public string $memberId,
        public string $drawnCode,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
