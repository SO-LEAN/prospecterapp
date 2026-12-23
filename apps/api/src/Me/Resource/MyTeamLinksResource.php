<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

final readonly class MyTeamLinksResource
{
    public function __construct(
        #[Offers('api_me_team_register_member')]
        public ?LinkResource $registerMember = null,
    ) {
    }
}
