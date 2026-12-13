<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class PipelineOpportunityLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'Move it to another stage', nullable: false)]
        #[Offers('api_opportunities_move')]
        public ?LinkResource $move = null,
        #[OA\Property(description: 'Win it', nullable: false)]
        #[Offers('api_opportunities_win')]
        public ?LinkResource $win = null,
        #[OA\Property(description: 'Lose it, with a reason', nullable: false)]
        #[Offers('api_opportunities_lose')]
        public ?LinkResource $lose = null,
    ) {
    }
}
