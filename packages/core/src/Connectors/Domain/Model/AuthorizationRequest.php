<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

final readonly class AuthorizationRequest
{
    /**
     * @param list<Scope> $scopes
     */
    public function __construct(
        public Provider $provider,
        public string $state,
        public string $codeVerifier,
        public array $scopes = [],
    ) {
    }
}
