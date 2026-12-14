<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\UnlinkErasedExchange;

final readonly class UnlinkErasedExchange
{
    public function __construct(
        public string $accountId,
        public string $opportunityId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
