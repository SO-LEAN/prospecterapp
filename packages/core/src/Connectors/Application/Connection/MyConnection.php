<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection;

/**
 * The provider is `google`. The state is `connected` or `toReconnect`. The e-mail import is `off`, `active` or
 * `toReconnect` (ADR 0133, 0154).
 */
final readonly class MyConnection
{
    public function __construct(
        public string $provider,
        public string $state,
        public string $account,
        public \DateTimeImmutable $connectedAt,
        public int $synced,
        public int $failed,
        public string $mailImport,
        public ?\DateTimeImmutable $lastNotifiedAt = null,
    ) {
    }
}
