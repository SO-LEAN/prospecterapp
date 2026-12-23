<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Event;

final readonly class ContactCollected
{
    /**
     * @param list<string> $organizationIds
     */
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $personId,
        public array $organizationIds,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
