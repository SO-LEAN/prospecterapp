<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\MailImport\StopMailImport;

final readonly class StopMailImport
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
