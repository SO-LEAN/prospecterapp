<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Event;

/**
 * An administrator removed a member from the account (ADR 0046, 0075). The member no longer signs in. What they did
 * stays in the other contexts' history, and what only they held goes to the administrator or ends.
 */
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
