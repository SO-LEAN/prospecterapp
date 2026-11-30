<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Event;

/**
 * A member joined the account (ADR 0046), under the profile the event names. An administrator registered them, or
 * the founder registered themselves when they opened the account.
 */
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
