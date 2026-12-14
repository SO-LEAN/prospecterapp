<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class SignUpReviewLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(description: 'Accept the sign-up, which opens its account. Offered only while it is to validate or frozen')]
        #[Offers('api_sign_ups_accept')]
        public ?LinkResource $accept = null,
        #[OA\Property(description: 'Refuse the sign-up, kept among the refused ones. Offered only while it is to validate or frozen')]
        #[Offers('api_sign_ups_refuse')]
        public ?LinkResource $refuse = null,
    ) {
    }
}
