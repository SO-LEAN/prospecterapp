<?php

declare(strict_types=1);

namespace App\Accounts\Controller;

use App\Accounts\Resource\SignUpCountResource;
use App\Accounts\SignUpReviewReader;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-ups')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class CountTheSignUpsAwaitingValidationController
{
    public function __construct(private SignUpReviewReader $signUps, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/sign-ups/awaiting-validation', name: 'api_sign_ups_awaiting_validation', methods: ['GET'])]
    #[OA\Get(summary: 'Count the sign-ups that await the super administrator\'s decision: confirmed, and neither frozen nor decided')]
    #[OA\Response(response: 200, description: 'The count', content: new Model(type: SignUpCountResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    public function __invoke(): JsonResponse
    {
        return $this->jsonResponses->of($this->signUps->countAwaitingValidation());
    }
}
