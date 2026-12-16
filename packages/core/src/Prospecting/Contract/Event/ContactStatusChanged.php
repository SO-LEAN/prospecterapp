<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

/**
 * An integration event published to the other contexts (ADR 0046, 0047). Where the account stands with a contact
 * changed: their prospecting status, a value of `ProspectingStatus`, is now this one. The events may arrive in any
 * order, so a context that keeps the status reads it again from `ConsultProspectingStatusesService`.
 */
final readonly class ContactStatusChanged
{
    public function __construct(
        public string $accountId,
        public string $contactId,
        public string $status,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
