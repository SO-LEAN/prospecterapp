<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class OpportunityLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'The organization it deals with')]
        public LinkResource $organization,
        #[OA\Property(description: 'Its end client', nullable: false)]
        public ?LinkResource $endClient = null,
        #[OA\Property(description: 'Its interlocutor', nullable: false)]
        public ?LinkResource $interlocutor = null,
        #[OA\Property(description: 'The exchange it was opened from', nullable: false)]
        public ?LinkResource $openedFrom = null,
        #[OA\Property(description: 'Move it to another stage, while it is open', nullable: false)]
        #[Offers('api_opportunities_move')]
        public ?LinkResource $move = null,
        #[OA\Property(description: 'Win it, while it is open', nullable: false)]
        #[Offers('api_opportunities_win')]
        public ?LinkResource $win = null,
        #[OA\Property(description: 'Lose it, with a reason, while it is open', nullable: false)]
        #[Offers('api_opportunities_lose')]
        public ?LinkResource $lose = null,
        #[OA\Property(description: 'Correct its name, end client, interlocutor and engagement', nullable: false)]
        #[Offers('api_opportunities_revise')]
        public ?LinkResource $revise = null,
        #[OA\Property(description: 'Erase it', nullable: false)]
        #[Offers('api_opportunities_erase')]
        public ?LinkResource $erase = null,
    ) {
    }
}
