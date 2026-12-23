<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

final readonly class PlannedExchange
{
    private const int MINUTES_WITHOUT_A_DURATION = 15;

    public function __construct(
        public \DateTimeImmutable $start,
        public ?int $minutes,
    ) {
    }

    public function busyPeriod(): BusyPeriod
    {
        return new BusyPeriod($this->start, $this->minutes ?? self::MINUTES_WITHOUT_A_DURATION);
    }
}
