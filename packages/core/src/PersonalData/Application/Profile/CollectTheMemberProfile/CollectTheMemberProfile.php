<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile\CollectTheMemberProfile;

final readonly class CollectTheMemberProfile
{
    public function __construct(
        public string $accountId,
        public string $registeredBy,
        public string $memberId,
        public string $profileId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
