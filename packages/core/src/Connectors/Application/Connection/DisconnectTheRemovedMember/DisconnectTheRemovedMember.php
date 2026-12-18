<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\DisconnectTheRemovedMember;

/**
 * A member removed from their account loses their connection at a provider: the access they gave is revoked there, and
 * then forgotten.
 */
final readonly class DisconnectTheRemovedMember
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
