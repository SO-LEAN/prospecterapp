<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

use App\Shared\Resource\LinkResource;

final readonly class FoundMemberLinksResource
{
    public function __construct(
        public LinkResource $self,
    ) {
    }
}
