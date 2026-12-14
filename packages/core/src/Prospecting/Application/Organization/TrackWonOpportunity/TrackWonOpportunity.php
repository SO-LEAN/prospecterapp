<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackWonOpportunity;

final readonly class TrackWonOpportunity
{
    /**
     * @param bool $won whether the opportunity is won, rather than erased
     */
    public function __construct(
        public string $accountId,
        public string $organizationId,
        public string $opportunityId,
        public bool $won,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
