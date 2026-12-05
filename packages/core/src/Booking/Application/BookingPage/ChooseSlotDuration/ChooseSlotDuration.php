<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\ChooseSlotDuration;

final readonly class ChooseSlotDuration
{
    /**
     * @param int $minutes how long each slot lasts: 15, 30 or 60
     */
    public function __construct(
        public string $memberId,
        public int $minutes,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
