<?php

declare(strict_types=1);

namespace App\Connectors\Google;

final readonly class AuthorizationRequest
{
    public function __construct(
        public string $state,
        public string $codeVerifier,
    ) {
    }
}
