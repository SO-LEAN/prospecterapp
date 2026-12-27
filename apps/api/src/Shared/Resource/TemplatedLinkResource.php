<?php

declare(strict_types=1);

namespace App\Shared\Resource;

use OpenApi\Attributes as OA;

/**
 * RFC 6570, HAL (ADR 0240).
 */
final readonly class TemplatedLinkResource
{
    public function __construct(
        public string $href,
        public string $method,
        #[OA\Property(enum: [true])]
        public bool $templated,
    ) {
    }
}
