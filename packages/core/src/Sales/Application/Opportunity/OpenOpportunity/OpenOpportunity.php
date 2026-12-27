<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\OpenOpportunity;

final readonly class OpenOpportunity
{
    public function __construct(
        public string $memberId,
        public string $opportunityId,
        public string $name,
        public ?string $organizationId,
        public ?string $exchangeId,
        public ?string $endClientId,
        public ?string $interlocutorId,
        public ?int $dailyRate,
        public ?\DateTimeImmutable $startsOn,
        public ?int $days,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
