<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use App\Shared\Resource\LinkResource;
use OpenApi\Attributes as OA;

final readonly class AccountListLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'The next slice. Offered only while more accounts follow', nullable: false)]
        public ?LinkResource $next = null,
    ) {
    }
}
