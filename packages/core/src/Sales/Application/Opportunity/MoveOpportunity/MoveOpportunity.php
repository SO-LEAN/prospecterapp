<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\MoveOpportunity;

final readonly class MoveOpportunity
{
    /**
     * @param string $stage `discovery`, `qualification`, `proposal`, `clientInterviews` or `negotiation`
     */
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public string $stage,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
