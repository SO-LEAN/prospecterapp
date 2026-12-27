<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\MarkExchangeDone;

final readonly class MarkExchangeDone
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $occurredAt,
        public ?string $report,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
