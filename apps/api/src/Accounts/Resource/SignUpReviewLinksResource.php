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
        #[OA\Property(description: 'Accept the sign-up, which opens its account. Offered only while it is to validate or frozen', nullable: false)]
        #[Offers('api_sign_ups_accept')]
        public ?LinkResource $accept = null,
        #[OA\Property(description: 'Attach the sign-up to an account that already uses Prospecter, which the person joins. Offered only while it is to validate or frozen', nullable: false)]
        #[Offers('api_sign_ups_attach')]
        public ?LinkResource $attach = null,
        #[OA\Property(description: 'Refuse the sign-up, kept among the refused ones. Offered only while it is to validate or frozen', nullable: false)]
        #[Offers('api_sign_ups_refuse')]
        public ?LinkResource $refuse = null,
        #[OA\Property(description: 'Freeze the sign-up, to decide on it later. Offered only while it is to validate', nullable: false)]
        #[Offers('api_sign_ups_freeze')]
        public ?LinkResource $freeze = null,
    ) {
    }
}
