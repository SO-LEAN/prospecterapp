<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

final readonly class ContactsLeftWithoutOrganization
{
    /**
     * @param list<string> $contactIds
     */
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $organizationId,
        public array $contactIds,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
