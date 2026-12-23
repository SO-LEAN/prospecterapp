<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\Connect;

final readonly class Connect
{
    public function __construct(
        public string $memberId,
        public string $state,
        public string $code,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
