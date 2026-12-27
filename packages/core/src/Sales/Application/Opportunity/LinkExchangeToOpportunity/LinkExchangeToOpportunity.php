<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToOpportunity;

final readonly class LinkExchangeToOpportunity
{
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
