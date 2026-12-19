<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Security\MemberThemselvesVoter;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Input\LoginEmailInput;
use App\SignIn\Resource\SignInResource;
use App\SignIn\SignInReader;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Member\RequestMyEmailChange\RequestMyEmailChange;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A member asks to sign in with another email (ADR 0032). Cognito emails a code to it, and the member signs in with
 * their current email until they give the code.
 */
#[OA\Tag('Sign-in')]
#[IsGranted('ROLE_USER')]
#[IsGranted(MemberThemselvesVoter::THEMSELVES)]
final readonly class RequestMyEmailChangeController
{
    public function __construct(private CommandBus $commandBus, private SignInReader $signInReader, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/me/sign-in/email-change', name: 'api_me_request_email_change', methods: ['POST'])]
    #[OA\Post(summary: 'Ask to sign in with another email: Cognito emails a code to it, and I sign in with my current email until I give the code')]
    #[OA\Response(response: 202, description: 'What I sign in with, unchanged until I give the code', content: new Model(type: SignInResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The super administrator in a member\'s place: the code could not be given there', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A missing or invalid email, one that another member signs in with (`loginEmailTaken`), or the one I sign in with (`sameLoginEmail`)', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] LoginEmailInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new RequestMyEmailChange($user->memberId(), $input->email));

        return $this->jsonResponses->of($this->signInReader->read($user->memberId()), Response::HTTP_ACCEPTED);
    }
}
