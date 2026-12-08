<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

use OpenApi\Attributes as OA;

/**
 * A sign-up just made, by its id, which its confirmation names. An email already known gets the same answer.
 */
final readonly class SignUpResource
{
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
    ) {
    }
}
