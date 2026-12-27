<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Event;

final readonly class MemberRemoved
{
    public function __construct(
        public string $accountId,
        public string $removedBy,
        public string $memberId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
