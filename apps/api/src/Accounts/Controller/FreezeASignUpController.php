<?php

declare(strict_types=1);

namespace App\Accounts\Controller;

use App\Accounts\Resource\SignUpReviewResource;
use App\Accounts\SignUpReviewReader;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\SignUp\FreezeASignUp\FreezeASignUp;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-ups')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class FreezeASignUpController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private SignUpReviewReader $reviews,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/sign-ups/{id}/freeze', name: 'api_sign_ups_freeze', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(summary: 'Freeze a sign-up to validate, to decide on it later: no account opens, and the sign-up can still be accepted or refused')]
    #[OA\Response(response: 200, description: 'The frozen sign-up', content: new Model(type: SignUpReviewResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown sign-up', content: new ProblemContent())]
    #[OA\Response(response: 409, description: 'The sign-up awaits no decision: its email is unconfirmed, or it is frozen, refused or accepted already', content: new ProblemContent())]
    public function __invoke(string $id): JsonResponse
    {
        $this->commandBus->dispatch(new FreezeASignUp(id: $id, executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->reviews->read($id));
    }
}
