<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\RemoveMailboxNotifications;

final readonly class RemoveMailboxNotifications
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
