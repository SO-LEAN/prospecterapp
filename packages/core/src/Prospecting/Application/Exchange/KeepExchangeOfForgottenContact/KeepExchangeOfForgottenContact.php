<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\KeepExchangeOfForgottenContact;

final readonly class KeepExchangeOfForgottenContact
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
