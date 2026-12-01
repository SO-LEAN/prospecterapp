<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;

/**
 * One of my prospecting platforms.
 */
final readonly class PlatformResource
{
    public function __construct(
        #[OA\Property(description: 'The address that opens the platform', example: 'https://www.malt.fr/')]
        public string $address,
        #[OA\Property(description: 'The domain name without www., shown when no mark is known for it', example: 'malt.fr')]
        public string $host,
    ) {
    }
}
