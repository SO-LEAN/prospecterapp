<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Event;

final readonly class ContactForgotten
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $personId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
