<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Security\User;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Credentials;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-in')]
#[IsGranted(AuthenticatedVoter::IS_IMPERSONATOR)]
final readonly class SignMeOutEverywhereController
{
    public function __construct(private Credentials $credentials)
    {
    }

    #[Route('/api/me/sign-in/global-sign-out', name: 'api_me_sign_out_everywhere', methods: ['POST'])]
    #[OA\Post(summary: 'Sign out everywhere, the AIs included, the member whose place the super administrator takes')]
    #[OA\Response(response: 204, description: 'The member\'s refresh tokens are revoked')]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not the super administrator in a member\'s place: a member signs out everywhere on the user pool', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user): Response
    {
        $this->credentials->signOutEverywhere($user->memberId());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
