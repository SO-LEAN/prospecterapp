<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\ListContactFacts;

final readonly class ContactFactsResponse
{
    private const int NO_REVISION = 0;

    public function __construct(
        public string $personId,
        public int $revision,
        public bool $present,
        public bool $hasEmail,
        public bool $hasPhone,
        public bool $hasMobile,
        public bool $hasLinkedIn,
    ) {
    }

    public static function absent(string $personId): self
    {
        return new self($personId, self::NO_REVISION, false, false, false, false, false);
    }
}
