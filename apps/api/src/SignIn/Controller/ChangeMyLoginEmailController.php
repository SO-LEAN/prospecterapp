<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Credentials;
use App\SignIn\Input\LoginEmailInput;
use App\SignIn\Resource\SignInResource;
use App\SignIn\SignInReader;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\PersonalData\Application\Profile\GiveTheProfileItsLoginEmail\GiveTheProfileItsLoginEmail;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The super administrator, in a member's place, changes the email the member signs in with, without a code: the
 * member may no longer read their old email (ADR 0032, 0262). The member themselves changes it with a code.
 */
#[OA\Tag('Sign-in')]
#[IsGranted(AuthenticatedVoter::IS_IMPERSONATOR)]
final readonly class ChangeMyLoginEmailController
{
    public function __construct(
        private Credentials $credentials,
        private CommandBus $commandBus,
        private SignInReader $signInReader,
        private JsonResponses $jsonResponses,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/me/sign-in/login-email', name: 'api_me_change_login_email', methods: ['PATCH'])]
    #[OA\Patch(summary: 'Change, without a code, the email that the member whose place the super administrator takes signs in with, and their profile\'s')]
    #[OA\Response(response: 200, description: 'What the member signs in with', content: new Model(type: SignInResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not the super administrator in a member\'s place: a member changes their email with a code', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'Missing or invalid email, or an email that another member signs in with', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] LoginEmailInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->credentials->changeLoginEmail($user->memberId(), $input->email);
        $this->commandBus->dispatch(new GiveTheProfileItsLoginEmail(memberId: $user->memberId(), profileId: $user->personId(), executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->signInReader->read($user->memberId()));
    }
}
