<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\Input\PipelineQuery;
use App\Opportunities\PipelineComposition;
use App\Opportunities\Resource\PipelineResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Opportunities')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ShowPipelineController
{
    public function __construct(private PipelineComposition $pipeline, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/pipeline', name: 'api_pipeline', methods: ['GET'])]
    #[OA\Get(summary: 'Get my account\'s open opportunities by stage: each stage\'s count and estimated amount, and its last entered opportunities, twenty at a time')]
    #[OA\Response(response: 200, description: 'The pipeline', content: new Model(type: PipelineResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'An unknown time zone, or an `after` that is not an id', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY, mapWhenEmpty: true)] PipelineQuery $query): JsonResponse
    {
        return $this->jsonResponses->of($this->pipeline->read($user->memberId(), $query->timeZone, $query->after));
    }
}
