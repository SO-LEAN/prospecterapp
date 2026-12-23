<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewOverlappingExchanges;

final readonly class ViewOverlappingExchanges
{
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $startsAt,
        public ?int $durationInMinutes = null,
    ) {
    }
}
