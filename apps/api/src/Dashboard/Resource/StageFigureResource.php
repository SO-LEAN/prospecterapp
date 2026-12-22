<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

use App\Opportunities\Resource\OpportunityResource;
use OpenApi\Attributes as OA;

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
