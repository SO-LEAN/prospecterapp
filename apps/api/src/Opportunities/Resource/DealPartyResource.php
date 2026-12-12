<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;

/** An organization an opportunity names, under the name Prospecting gives it now. */
final readonly class DealPartyResource
{
    public function __construct(
        public string $id,
        #[OA\Property(description: 'Its name in Prospecting now. Null once the account no longer prospects it, which the screens show as « Entreprise qui n\'est plus suivie »')]
        public ?string $name,
    ) {
    }
}
