<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\CheckMyConnection;

final readonly class CheckMyConnection
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
