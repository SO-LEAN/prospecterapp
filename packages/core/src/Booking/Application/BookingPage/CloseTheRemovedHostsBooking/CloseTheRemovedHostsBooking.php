<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\CloseTheRemovedHostsBooking;

/**
 * A host was removed from their account: their public link no longer offers any slot.
 */
final readonly class CloseTheRemovedHostsBooking
{
    public function __construct(
        public string $hostId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
