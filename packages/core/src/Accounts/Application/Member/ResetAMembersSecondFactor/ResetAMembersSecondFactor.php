<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ResetAMembersSecondFactor;

final readonly class ResetAMembersSecondFactor
{
    public function __construct(
        public string $administratorId,
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
