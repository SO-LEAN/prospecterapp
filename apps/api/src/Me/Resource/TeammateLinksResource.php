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
        #[OA\Property(description: 'Change the roles they work with. Only an administrator gets it, on every member', nullable: false)]
        #[Offers('api_me_team_change_member_roles')]
        public ?LinkResource $changeRoles = null,
        #[OA\Property(description: 'Remove them from my account. Only an administrator gets it, on every member but themselves', nullable: false)]
        #[Offers('api_me_team_remove_member')]
        public ?LinkResource $remove = null,
        #[OA\Property(description: 'Read what they still have in progress, before removing them. Offered with `remove`', nullable: false)]
        #[Offers('api_me_team_member_removal')]
        public ?LinkResource $removal = null,
        #[OA\Property(description: 'Reset the second factor they lost. Only an administrator gets it, on every member but themselves who turned a second factor on', nullable: false)]
        #[Offers('api_me_team_reset_second_factor')]
        public ?LinkResource $resetSecondFactor = null,
    ) {
    }
}
