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
        #[Offers('api_me_request_email_change')]
        #[OA\Property(description: 'Ask for a code sent to a new email. Offered only to the member themselves', nullable: false)]
        public ?LinkResource $requestMyEmailChange = null,
        #[Offers('api_me_confirm_email_change')]
        #[OA\Property(description: 'Give that code, to sign in with the new email. Offered only to the member themselves', nullable: false)]
        public ?LinkResource $confirmMyEmailChange = null,
        #[Offers('api_me_change_login_email')]
        #[OA\Property(description: 'Change the email the member signs in with, without a code. Offered only to the super administrator in a member\'s place', nullable: false)]
        public ?LinkResource $changeMyLoginEmail = null,
        #[OA\Property(description: 'Set a new password without the current one. Offered only to the super administrator in a member\'s place', nullable: false)]
        public ?LinkResource $setMyPassword = null,
        #[OA\Property(description: 'Stop asking for the authenticator app\'s code. Offered only to the super administrator in a member\'s place, while the app is on', nullable: false)]
        public ?LinkResource $turnMyAuthenticatorAppOff = null,
        #[OA\Property(description: 'End every session, the AIs\' included. Offered only to the super administrator in a member\'s place', nullable: false)]
        public ?LinkResource $signMeOutEverywhere = null,
    ) {
    }
}
