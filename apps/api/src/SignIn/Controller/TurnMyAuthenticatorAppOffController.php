<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Security\User;
use App\Shared\Resource\ProblemContent;
use App\SignIn\AuthenticatorApps;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-in')]
#[IsGranted(AuthenticatedVoter::IS_IMPERSONATOR)]
final readonly class TurnMyAuthenticatorAppOffController
{
    public function __construct(private AuthenticatorApps $authenticatorApps)
    {
    }

    #[Route('/api/me/sign-in/authenticator-app', name: 'api_me_turn_authenticator_app_off', methods: ['DELETE'])]
    #[OA\Delete(summary: 'Stop asking for the authenticator app\'s code, for the member whose place the super administrator takes')]
    #[OA\Response(response: 204, description: 'The member signs in with their password alone')]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not the super administrator in a member\'s place: a member turns their app off on the user pool', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user): Response
    {
        $this->authenticatorApps->turnOff($user->memberId());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
