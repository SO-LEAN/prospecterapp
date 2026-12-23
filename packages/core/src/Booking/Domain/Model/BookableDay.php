<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

final readonly class BookableDay
{
    /**
     * @param string     $day   YYYY-MM-DD
     * @param list<Slot> $slots
     */
    public function __construct(
        public string $day,
        public array $slots,
    ) {
    }
}
