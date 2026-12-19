<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

final readonly class SignInLinksResource
{
    public function __construct(
        public LinkResource $self,
        public LinkResource $changeMyLoginEmail,
        #[Offers('api_me_request_email_change')]
        public LinkResource $requestMyEmailChange,
        #[Offers('api_me_confirm_email_change')]
        public LinkResource $confirmMyEmailChange,
        #[OA\Property(description: 'Set a new password without the current one. Offered only to the super administrator in a member\'s place', nullable: false)]
        public ?LinkResource $setMyPassword = null,
        #[OA\Property(description: 'Stop asking for the authenticator app\'s code. Offered only to the super administrator in a member\'s place, while the app is on', nullable: false)]
        public ?LinkResource $turnMyAuthenticatorAppOff = null,
        #[OA\Property(description: 'End every session, the AIs\' included. Offered only to the super administrator in a member\'s place', nullable: false)]
        public ?LinkResource $signMeOutEverywhere = null,
    ) {
    }
}
