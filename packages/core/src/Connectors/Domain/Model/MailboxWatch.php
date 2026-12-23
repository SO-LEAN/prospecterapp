<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

final readonly class MailboxWatch
{
    public function __construct(
        public string $historyId,
        public \DateTimeImmutable $expiresAt,
    ) {
    }
}
