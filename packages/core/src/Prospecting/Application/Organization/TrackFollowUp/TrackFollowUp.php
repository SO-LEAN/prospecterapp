<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackFollowUp;

final readonly class TrackFollowUp
{
    /**
     * @param string|null $exchangeId the exchange whose change asks for it, read by its key rather than from the
     *                                organization's timeline, which may not show the change yet
     */
    public function __construct(
        public string $accountId,
        public string $organizationId,
        public \DateTimeImmutable $executedAt,
        public ?string $exchangeId = null,
    ) {
    }
}
