<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ResetAMembersSecondFactor;

/**
 * An administrator resets the second factor of a member who lost it. The member signs in with their password alone
 * again, and adds a new second factor.
 */
final readonly class ResetAMembersSecondFactor
{
    public function __construct(
        public string $administratorId,
        public string $memberId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
