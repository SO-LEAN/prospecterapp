<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchange;

final readonly class StopKeepingExchange
{
    public function __construct(
        public string $memberId,
        public string $organizationId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
