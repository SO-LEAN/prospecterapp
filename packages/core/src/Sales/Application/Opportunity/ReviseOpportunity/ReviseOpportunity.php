<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ReviseOpportunity;

/**
 * What a corrected opportunity carries, and its notes. The organization it deals with and the exchange it was opened
 * from stay as they are.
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
        public ?string $notes,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
