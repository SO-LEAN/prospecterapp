<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

/**
 * A day a booker can choose, on the host's clock, with its slots.
 */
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
