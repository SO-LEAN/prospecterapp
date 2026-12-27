<?php

declare(strict_types=1);

namespace App\Accounts\Controller;

use App\Accounts\Input\SignUpAttachmentInput;
use App\Accounts\Resource\SignUpReviewResource;
use App\Accounts\SignUpReviewReader;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Identities;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use App\SignIn\SignUps;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\SignUp\AttachASignUp\AttachASignUp;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-ups')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class AttachASignUpController
{
    public function __construct(
        private CommandBus $commandBus,
        private Identities $identities,
        private ClockInterface $clock,
        private SignUps $signUps,
        private SignUpReviewReader $reviews,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/sign-ups/{id}/attachment', name: 'api_sign_ups_attach', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(summary: 'Attach a sign-up whose email is confirmed to an account that already uses Prospecter: the person who signed up joins it with the chosen roles, and signs in')]
    #[OA\Response(response: 200, description: 'The accepted sign-up', content: new Model(type: SignUpReviewResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown sign-up or account', content: new ProblemContent())]
    #[OA\Response(response: 409, description: 'The sign-up awaits no decision: its email is unconfirmed, or it is refused or accepted already', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'No role the person works with, or an invalid account or role', content: new ProblemContent())]
    public function __invoke(string $id, #[MapRequestPayload] SignUpAttachmentInput $input): JsonResponse
    {
        $this->commandBus->dispatch(new AttachASignUp(
            id: $id,
            accountId: $input->account,
            profileId: $this->identities->next(),
            roles: $input->roleCodes(),
            executedAt: $this->clock->now(),
        ));
        $this->signUps->letSignIn($id);

        return $this->jsonResponses->of($this->reviews->read($id));
    }
}
