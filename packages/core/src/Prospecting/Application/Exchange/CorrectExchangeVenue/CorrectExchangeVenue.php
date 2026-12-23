<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\CorrectExchangeVenue;

final readonly class CorrectExchangeVenue
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public ?string $place,
        public ?string $link,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
