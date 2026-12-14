<?php

declare(strict_types=1);

namespace App\Accounts\Controller;

use App\Accounts\Resource\SignUpReviewResource;
use App\Accounts\SignUpReviewReader;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-ups')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class ViewASignUpController
{
    public function __construct(private SignUpReviewReader $signUps, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/sign-ups/{id}', name: 'api_sign_ups_show', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'View a sign-up, with what the super administrator may decide')]
    #[OA\Response(response: 200, description: 'The sign-up', content: new Model(type: SignUpReviewResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown sign-up', content: new ProblemContent())]
    public function __invoke(string $id): JsonResponse
    {
        return $this->jsonResponses->of($this->signUps->read($id));
    }
}
