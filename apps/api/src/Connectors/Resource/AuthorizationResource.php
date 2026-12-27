<?php

declare(strict_types=1);

namespace App\Connectors\Resource;

use OpenApi\Attributes as OA;

final readonly class AuthorizationResource
{
    public function __construct(
        #[OA\Property(format: 'uri')]
        public string $address,
    ) {
    }
}
