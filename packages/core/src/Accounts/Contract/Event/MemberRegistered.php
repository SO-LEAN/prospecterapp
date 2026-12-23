<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Event;

final readonly class MemberRegistered
{
    public function __construct(
        public string $accountId,
        public string $registeredBy,
        public string $memberId,
        public string $profileId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
