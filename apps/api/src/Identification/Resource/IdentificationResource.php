<?php

declare(strict_types=1);

namespace App\Identification\Resource;

use OpenApi\Attributes as OA;

final readonly class IdentificationResource
{
    /**
     * @param list<CandidateResource> $candidates
     */
    public function __construct(
        #[OA\Property(enum: ['known', 'new', 'toConfirm'])]
        public string $status,
        public array $candidates,
    ) {
    }
}
