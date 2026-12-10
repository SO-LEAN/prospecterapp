<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ReviseOpportunity;

/**
 * What the opportunity carries once corrected, but the organization it deals with and the exchange it was opened from.
 */
final readonly class ReviseOpportunity
{
    /**
     * @param ?int $dailyRate in euro cents
     */
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public string $name,
        public ?string $endClientId,
        public ?string $interlocutorId,
        public ?int $dailyRate,
        public ?\DateTimeImmutable $startsOn,
        public ?int $days,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
