<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

final readonly class PipelineStageLinksResource
{
    public function __construct(
        #[OA\Property(description: 'The stage\'s next opportunities, when it holds more', nullable: false)]
        public ?LinkResource $next = null,
    ) {
    }
}
