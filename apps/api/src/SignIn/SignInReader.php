<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Security\IntentLinks;
use App\Security\MemberThemselvesVoter;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use App\SignIn\Resource\SignInLinksResource;
use App\SignIn\Resource\SignInResource;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;

/**
 * Reads what a member signs in with from the user pool, with the changes the member may make to it.
 */
final readonly class SignInReader
{
    public function __construct(private Credentials $credentials, private Links $links, private IntentLinks $intentLinks)
    {
    }

    public function read(string $memberId): SignInResource
    {
        $authenticatorAppIsOn = $this->credentials->authenticatorAppIsOn($memberId);

        return new SignInResource($this->credentials->loginEmailOf($memberId), $authenticatorAppIsOn, new SignInLinksResource(
            $this->links->to('api_me_sign_in'),
            requestMyEmailChange: $this->themselvesLinkTo('api_me_request_email_change'),
            confirmMyEmailChange: $this->themselvesLinkTo('api_me_confirm_email_change'),
            changeMyLoginEmail: $this->recoveryLinkTo('api_me_change_login_email'),
            setMyPassword: $this->recoveryLinkTo('api_me_set_password'),
            turnMyAuthenticatorAppOff: $authenticatorAppIsOn ? $this->recoveryLinkTo('api_me_turn_authenticator_app_off') : null,
            signMeOutEverywhere: $this->recoveryLinkTo('api_me_sign_out_everywhere'),
        ));
    }

    /**
     * A gesture that the member makes as themselves alone: Cognito checks its code with their own access token.
     */
    private function themselvesLinkTo(string $route): ?LinkResource
    {
        return $this->intentLinks->holds(MemberThemselvesVoter::THEMSELVES) ? $this->links->to($route) : null;
    }

    /**
     * A gesture that recovers a member's sign-in through the API, offered to the super administrator in their place
     * alone: the member does it on the user pool.
     */
    private function recoveryLinkTo(string $route): ?LinkResource
    {
        return $this->intentLinks->holds(AuthenticatedVoter::IS_IMPERSONATOR) ? $this->links->to($route) : null;
    }
}
