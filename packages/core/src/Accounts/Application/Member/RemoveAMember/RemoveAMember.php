<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\RemoveAMember;

/**
 * An administrator removes a member from their account. The member no longer signs in and leaves the team. What they
 * did stays in the history.
 */
final readonly class RemoveAMember
{
    public function __construct(
        public string $administratorId,
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
