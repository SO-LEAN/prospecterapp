<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackFollowUp;

final readonly class TrackFollowUp
{
    /**
     * @param string|null $exchangeId read by its key, because the organization's timeline may not show the change yet
     */
    public function __construct(
        public string $accountId,
        public string $organizationId,
        public \DateTimeImmutable $executedAt,
        public ?string $exchangeId = null,
    ) {
    }
}
