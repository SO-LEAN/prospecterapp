<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToItsOnlyOpenOpportunity;

final readonly class LinkExchangeToItsOnlyOpenOpportunity
{
    public function __construct(
        public string $accountId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
