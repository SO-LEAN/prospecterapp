<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Event;

final readonly class BookerIdentified
{
    public function __construct(
        public string $appointmentId,
        public string $accountId,
        public string $hostId,
        public string $personId,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
