<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\EraseExchangeOfContactLeftUnattached;

final readonly class EraseExchangeOfContactLeftUnattached
{
    public function __construct(
        public string $accountId,
        public string $holderId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
