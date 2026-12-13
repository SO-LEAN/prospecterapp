<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

use App\Opportunities\Resource\OpportunityResource;
use OpenApi\Attributes as OA;

/**
 * A stage of my opportunities: the passages that ended in it, and the average days they spent in it, null without a
 * passage.
 */
final readonly class StageFigureResource
{
    public function __construct(
        #[OA\Property(enum: OpportunityResource::STAGES)]
        public string $stage,
        public int $passages,
        public ?float $averageDays,
    ) {
    }
}
