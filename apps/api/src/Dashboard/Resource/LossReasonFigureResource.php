<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

use App\Opportunities\Resource\OpportunityResource;
use OpenApi\Attributes as OA;

final readonly class LossReasonFigureResource
{
    public function __construct(
        #[OA\Property(enum: OpportunityResource::LOSS_REASONS)]
        public string $reason,
        public int $opportunities,
    ) {
    }
}
