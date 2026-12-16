<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

/**
 * The links Accounts offers on my team: whom I may invite. My team's composition copies them into `TeamLinksResource`
 * (ADR 0217).
 */
final readonly class MyTeamLinksResource
{
    public function __construct(
        #[Offers('api_me_team_register_member')]
        public ?LinkResource $registerMember = null,
    ) {
    }
}
