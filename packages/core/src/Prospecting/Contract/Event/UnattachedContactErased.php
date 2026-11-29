<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

/**
 * An integration event published to the other contexts (ADR 0046, 0047). This contact was erased, because nobody
 * attached them within 30 days after their last meeting with the member who holds them (ADR 0146).
 */
final readonly class UnattachedContactErased
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $personId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
