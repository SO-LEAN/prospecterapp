<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Event;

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
