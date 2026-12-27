<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RemoveAMember;

final readonly class RemoveAMember
{
    public function __construct(
        public string $administratorId,
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
