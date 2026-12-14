<?php

declare(strict_types=1);

namespace App\Accounts\Controller;

use App\Accounts\Input\SignUpListQuery;
use App\Accounts\Resource\SignUpReviewListResource;
use App\Accounts\SignUpReviewReader;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Sign-ups')]
#[IsGranted(User::SUPER_ADMIN)]
final readonly class ListTheSignUpsController
{
    public function __construct(private SignUpReviewReader $signUps, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/sign-ups', name: 'api_sign_ups_list', methods: ['GET'])]
    #[OA\Get(summary: 'List the sign-ups to validate, frozen ones included, or the refused ones, the oldest first')]
    #[OA\Response(response: 200, description: 'A slice of the list, the next one at the link next', content: new Model(type: SignUpReviewListResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a super administrator', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'An unknown list or query parameter', content: new ProblemContent())]
    public function __invoke(#[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] SignUpListQuery $query = new SignUpListQuery()): JsonResponse
    {
        return $this->jsonResponses->of($this->signUps->list($query->list, $query->after));
    }
}
