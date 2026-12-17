<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile\GiveTheProfileItsLoginEmail;

final readonly class GiveTheProfileItsLoginEmail
{
    public function __construct(
        public string $memberId,
        public string $profileId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
