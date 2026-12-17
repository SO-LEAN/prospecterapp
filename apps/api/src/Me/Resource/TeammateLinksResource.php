<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

/**
 * What I may do on a member of my team.
 */
final readonly class TeammateLinksResource
{
    public function __construct(
        #[OA\Property(description: 'Change the roles they work with. Offered only to an administrator, on every member', nullable: false)]
        #[Offers('api_me_team_change_member_roles')]
        public ?LinkResource $changeRoles = null,
    ) {
    }
}
