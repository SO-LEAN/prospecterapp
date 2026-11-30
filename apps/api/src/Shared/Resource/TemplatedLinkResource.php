<?php

declare(strict_types=1);

namespace App\Shared\Resource;

use OpenApi\Attributes as OA;

/**
 * A link whose `href` is a URI template (RFC 6570): the client puts its values in place of the `{…}` variables, then
 * calls `method` on it (HAL, ADR 0240).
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
