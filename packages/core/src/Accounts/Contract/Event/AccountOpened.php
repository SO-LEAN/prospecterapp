<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Event;

final readonly class AccountOpened
{
    public function __construct(
        public string $accountId,
        public string $founderId,
        public string $founderProfileId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
