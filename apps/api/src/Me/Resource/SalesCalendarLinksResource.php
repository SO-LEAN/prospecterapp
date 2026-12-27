<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;

final readonly class SalesCalendarLinksResource
{
    public function __construct(
        public LinkResource $self,
    ) {
    }
}
