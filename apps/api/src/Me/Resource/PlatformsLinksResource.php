<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

/**
 * A member may always change their own platforms.
 */
final readonly class PlatformsLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[Offers('api_me_change_platforms')]
        public LinkResource $changeMyPlatforms,
    ) {
    }
}
