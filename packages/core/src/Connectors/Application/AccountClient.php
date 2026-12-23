<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application;

/**
 * It holds the client's id, never its secret (ADR 0125).
 */
final readonly class AccountClient
{
    public function __construct(
        public string $provider,
        public string $clientId,
        public ?string $mailboxTopic = null,
        public ?string $mailboxPushAccount = null,
    ) {
    }
}
