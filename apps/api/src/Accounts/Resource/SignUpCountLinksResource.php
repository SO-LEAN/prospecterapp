<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use App\Shared\Resource\LinkResource;

final readonly class SignUpCountLinksResource
{
    public function __construct(public LinkResource $self)
    {
    }
}
