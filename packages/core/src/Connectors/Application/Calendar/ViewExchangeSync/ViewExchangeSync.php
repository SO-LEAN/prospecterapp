<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar\ViewExchangeSync;

final readonly class ViewExchangeSync
{
    public function __construct(
        public string $memberId,
        public string $exchangeId,
        public \DateTimeImmutable $readAt,
    ) {
    }
}
