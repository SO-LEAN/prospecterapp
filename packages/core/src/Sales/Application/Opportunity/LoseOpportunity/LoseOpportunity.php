<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LoseOpportunity;

final readonly class LoseOpportunity
{
    /**
     * @param ?string $reason `price`, `timing`, `anotherCandidateChosen`, `projectAbandoned` or `other`
     */
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public ?string $reason,
        public ?string $comment,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
