<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\TransferContact;

final readonly class TransferContact
{
    public function __construct(
        public string $prospectorId,
        public string $contactId,
        public string $colleagueId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
