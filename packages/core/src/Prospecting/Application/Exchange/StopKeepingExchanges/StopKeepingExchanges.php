<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchanges;

final readonly class StopKeepingExchanges
{
    public function __construct(
        public string $memberId,
        public string $organizationId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
