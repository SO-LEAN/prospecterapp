<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

/**
 * The user pool and its client are public by nature. The endpoint is given only when it is not AWS's own (MiniStack
 * through nginx, locally).
 */
final readonly class UserPoolResource
{
    public function __construct(
        public string $region,
        public string $userPoolId,
        public string $clientId,
        public ?string $endpoint,
    ) {
    }
}
