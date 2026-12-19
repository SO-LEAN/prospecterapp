<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Security\MemberThemselvesVoter;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use App\SignIn\Credentials;
use App\SignIn\Input\EmailCodeInput;
use App\SignIn\Resource\SignInResource;
use App\SignIn\SignInReader;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\PersonalData\Application\Profile\GiveTheProfileItsLoginEmail\GiveTheProfileItsLoginEmail;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The member gives the code Cognito emailed to their new email (ADR 0032). Cognito checks it with the member's own
 * access token, then the member signs in with the new email, and their profile takes it.
 */
#[OA\Tag('Sign-in')]
#[IsGranted('ROLE_USER')]
#[IsGranted(MemberThemselvesVoter::THEMSELVES)]
final readonly class ConfirmMyEmailChangeController
{
    public function __construct(
        private Credentials $credentials,
        private CommandBus $commandBus,
        private SignInReader $signInReader,
        private JsonResponses $jsonResponses,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/me/sign-in/email-change/confirmation', name: 'api_me_confirm_email_change', methods: ['POST'])]
    #[OA\Post(summary: 'Give the code Cognito emailed to my new email: I sign in with it from now on, and my profile shows it')]
    #[OA\Response(response: 200, description: 'What I sign in with', content: new Model(type: SignInResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The super administrator in a member\'s place: Cognito would check the code on the super administrator', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A missing code, a wrong one (`codeMismatch`), or one that expired or that nobody asked for (`emailCodeExpired`)', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] EmailCodeInput $input, #[CurrentUser] User $user, Request $request): JsonResponse
    {
        $this->credentials->confirmEmailChange(self::accessTokenOf($request), $input->code);
        $this->commandBus->dispatch(new GiveTheProfileItsLoginEmail(memberId: $user->memberId(), profileId: $user->personId(), executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->signInReader->read($user->memberId()));
    }

    /**
     * The firewall checked the bearer token: Cognito verifies the new email only for the member it names.
     */
    private static function accessTokenOf(Request $request): string
    {
        return substr((string) $request->headers->get('Authorization'), strlen('Bearer '));
    }
}
