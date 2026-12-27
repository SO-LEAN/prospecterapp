<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Contract\Event;

/** The booker takes `bookerId` when nobody in the account matches them (ADR 0164). */
final readonly class SlotBooked
{
    public function __construct(
        public string $appointmentId,
        public string $accountId,
        public string $hostId,
        public string $bookerId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
