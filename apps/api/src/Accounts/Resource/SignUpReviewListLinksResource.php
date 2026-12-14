<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

final readonly class SignUpReviewListLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'The next slice. Offered only while more sign-ups follow', nullable: false)]
        public ?LinkResource $next = null,
    ) {
    }
}
