<?php

declare(strict_types=1);

namespace App\Identification\Resource;

use OpenApi\Attributes as OA;

/**
 * What a person's or an organization's clues designate: `known` (one candidate), `new` (none) or `toConfirm`
 * (several candidates, for the member to choose from).
 */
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
