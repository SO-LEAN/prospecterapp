<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Security\User;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Credentials;
use App\SignIn\Input\PasswordInput;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-in')]
#[IsGranted(AuthenticatedVoter::IS_IMPERSONATOR)]
final readonly class SetMyPasswordController
{
    public function __construct(private Credentials $credentials)
    {
    }

    #[Route('/api/me/sign-in/password', name: 'api_me_set_password', methods: ['PUT'])]
    #[OA\Put(summary: 'Set a new password, without the current one, for the member whose place the super administrator takes')]
    #[OA\Response(response: 204, description: 'The member signs in with the new password')]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not the super administrator in a member\'s place: a member changes their password on the user pool', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'Missing password', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] PasswordInput $input, #[CurrentUser] User $user): Response
    {
        $this->credentials->changePassword($user->memberId(), $input->password);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
