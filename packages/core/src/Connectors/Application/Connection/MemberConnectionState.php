<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection;

final readonly class MemberConnectionState
{
    public function __construct(
        public string $memberId,
        public string $state,
    ) {
    }
}
