<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Event;

/**
 * A forgotten contact is absent, at revision 0. The means of reach are null in a fact of the event's first version
 * (ADR 0141).
 */
final readonly class ContactFactsChanged
{
    public function __construct(
        public string $accountId,
        public string $personId,
        public int $revision,
        public bool $present,
        public ?bool $hasEmail,
        public ?bool $hasPhone,
        public ?bool $hasMobile,
        public ?bool $hasLinkedIn,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
