<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

/**
 * The events may arrive in any order, so a context that keeps the status reads it again from
 * `ViewProspectingStatusesService`.
 */
final readonly class OrganizationStatusChanged
{
    /**
     * @param string $status a `ProspectingStatus` value
     */
    public function __construct(
        public string $accountId,
        public string $organizationId,
        public string $status,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
