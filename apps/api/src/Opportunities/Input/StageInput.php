<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use App\Opportunities\Resource\OpportunityResource;
use OpenApi\Attributes as OA;

final readonly class StageInput
{
    public function __construct(
        #[OA\Property(description: 'The stage it moves to', enum: OpportunityResource::STAGES)]
        public string $stage = '',
    ) {
    }
}
