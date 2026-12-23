<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\MarkExchangeMissed;

final readonly class MarkExchangeMissed
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
