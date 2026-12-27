<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\UnlinkExchangeFromOpportunity;

final readonly class UnlinkExchangeFromOpportunity
{
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
