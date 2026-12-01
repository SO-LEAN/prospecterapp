<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\CheckMyConnection;

/**
 * Asks a provider that I connected whether it still grants the access that I gave it.
 */
final readonly class CheckMyConnection
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
