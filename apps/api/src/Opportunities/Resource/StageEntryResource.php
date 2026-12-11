<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use OpenApi\Attributes as OA;

/** A stage an opportunity entered, on its timeline. */
final readonly class StageEntryResource
{
    public function __construct(
        #[OA\Property(enum: OpportunityResource::STAGES)]
        public string $stage,
        #[OA\Property(format: 'date-time')]
        public string $enteredAt,
    ) {
    }
}
