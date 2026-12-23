<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\CloseTheRemovedHostsBooking;

final readonly class CloseTheRemovedHostsBooking
{
    public function __construct(
        public string $hostId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
