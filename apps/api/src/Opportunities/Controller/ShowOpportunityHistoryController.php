<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\Input\OpportunityHistoryQuery;
use App\Opportunities\OpportunityComposition;
use App\Opportunities\Resource\OpportunityHistoryResource;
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
final readonly class ShowOpportunityHistoryController
{
    public function __construct(private OpportunityComposition $opportunities, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/opportunities/closed', name: 'api_opportunities_closed', methods: ['GET'], priority: 1)]
    #[OA\Get(summary: 'Get my account\'s closed opportunities, the last closed first, twenty at a time: the won or the lost ones, closed in a period')]
    #[OA\Response(response: 200, description: 'The history', content: new Model(type: OpportunityHistoryResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'An unknown outcome or time zone, a period\'s bound that is not a day, or an `after` that is not an id', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY, mapWhenEmpty: true)] OpportunityHistoryQuery $query): JsonResponse
    {
        return $this->jsonResponses->of($this->opportunities->history($user->memberId(), $query));
    }
}
