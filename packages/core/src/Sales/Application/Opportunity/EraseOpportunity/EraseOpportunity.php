<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\EraseOpportunity;

final readonly class EraseOpportunity
{
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
