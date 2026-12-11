<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;

/** An organization an opportunity names, under the name Prospecting gives it now. */
final readonly class DealPartyResource
{
    public function __construct(
        public string $id,
        #[OA\Property(description: 'Its current name, or the one the opportunity kept once the account no longer prospects it')]
        public string $name,
    ) {
    }
}
