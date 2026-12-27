<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class TeamLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'Invite a member into my account. Offered only to an administrator', nullable: false)]
        #[Offers('api_me_team_register_member')]
        public ?LinkResource $registerMember = null,
    ) {
    }
}
