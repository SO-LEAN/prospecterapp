<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

final readonly class BusyPeriod
{
    public function __construct(
        public \DateTimeImmutable $start,
        public int $minutes,
    ) {
    }

    public function overlaps(\DateTimeImmutable $from, \DateTimeImmutable $until): bool
    {
        return $this->start < $until && $from < $this->start->modify(sprintf('+%d minutes', $this->minutes));
    }
}
