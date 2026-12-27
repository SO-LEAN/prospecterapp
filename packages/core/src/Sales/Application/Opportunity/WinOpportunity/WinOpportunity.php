<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\WinOpportunity;

final readonly class WinOpportunity
{
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
