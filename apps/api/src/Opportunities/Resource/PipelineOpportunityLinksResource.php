<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;

final readonly class PipelineOpportunityLinksResource
{
    public function __construct(
        public LinkResource $self,
    ) {
    }
}
