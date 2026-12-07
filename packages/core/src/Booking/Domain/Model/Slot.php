<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

/**
 * A slot of a booking page, on the host's clock. A taken slot overlaps a time when the host is busy. The page shows it
 * without saying why, and nobody can book it.
 */
final readonly class Slot
{
    private function __construct(
        public \DateTimeImmutable $start,
        public bool $taken,
    ) {
    }

    public static function free(\DateTimeImmutable $start): self
    {
        return new self($start, false);
    }

    public static function taken(\DateTimeImmutable $start): self
    {
        return new self($start, true);
    }
}
