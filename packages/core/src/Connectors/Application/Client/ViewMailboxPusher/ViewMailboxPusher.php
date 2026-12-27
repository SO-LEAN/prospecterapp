<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMailboxPusher;

/**
 * No member asks for it: Prospecter reads it to trust a notification (ADR 0154).
 */
final readonly class ViewMailboxPusher
{
    public function __construct(
        public string $accountId,
        public string $provider,
    ) {
    }
}
