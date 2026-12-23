<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ConfigureMailboxNotifications;

final readonly class ConfigureMailboxNotifications
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public string $topic,
        public string $pushAccount,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
