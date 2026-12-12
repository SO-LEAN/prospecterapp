<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use App\Shared\Resource\LinkResource;

final readonly class WhoToFollowUpLinksResource
{
    public function __construct(public LinkResource $self)
    {
    }
}
