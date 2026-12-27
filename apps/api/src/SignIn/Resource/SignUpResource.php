<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

use OpenApi\Attributes as OA;

/**
 * An email already known gets the same answer, with a fresh id.
 */
final readonly class SignUpResource
{
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
    ) {
    }
}
