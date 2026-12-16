<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

/**
 * An integration event published to the other contexts (ADR 0046, 0047). Where the account stands with an
 * organization it prospects changed: its prospecting status, a value of `ProspectingStatus`, is now this one. The
 * events may arrive in any order, so a context that keeps the status reads it again from
 * `ConsultProspectingStatusesService`.
 */
final readonly class OrganizationStatusChanged
{
    public function __construct(
        public string $accountId,
        public string $organizationId,
        public string $status,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
