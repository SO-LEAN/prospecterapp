<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\ViewMyConnections;

final readonly class ViewMyConnections
{
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $readAt,
    ) {
    }
}
