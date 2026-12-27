<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\KeepExchangeOfAttachedContact;

final readonly class KeepExchangeOfAttachedContact
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $organizationId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
