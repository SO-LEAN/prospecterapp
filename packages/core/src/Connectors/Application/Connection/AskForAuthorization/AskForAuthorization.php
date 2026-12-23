<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\AskForAuthorization;

final readonly class AskForAuthorization
{
    public function __construct(
        public string $memberId,
        public string $provider,
        public string $state,
        public string $codeVerifier,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
