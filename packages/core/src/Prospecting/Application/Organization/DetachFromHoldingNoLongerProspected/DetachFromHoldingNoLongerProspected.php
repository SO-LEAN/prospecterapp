<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\DetachFromHoldingNoLongerProspected;

/**
 * Detaches one subsidiary from its holding, which the account no longer prospects (ADR 0243).
 */
final readonly class DetachFromHoldingNoLongerProspected
{
    public function __construct(
        public string $memberId,
        public string $holdingId,
        public string $organizationId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
