<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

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
