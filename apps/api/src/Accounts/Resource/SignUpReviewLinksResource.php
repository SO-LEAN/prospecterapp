<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use App\Shared\Resource\LinkResource;

final readonly class SignUpReviewLinksResource
{
    public function __construct(
        public LinkResource $self,
    ) {
    }
}
