<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewUpcomingExchanges;

final readonly class ViewUpcomingExchanges
{
    public function __construct(
        public string $prospectorId,
        public string $personId,
        public \DateTimeImmutable $asOf,
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
