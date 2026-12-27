<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\Input\SleepingOpportunitiesQuery;
use App\Opportunities\Resource\SleepingOpportunitiesResource;
use App\Opportunities\SleepingOpportunitiesComposition;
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
final readonly class ShowSleepingOpportunitiesController
{
    public function __construct(private SleepingOpportunitiesComposition $sleepingOpportunities, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/me/sleeping-opportunities', name: 'api_me_sleeping_opportunities', methods: ['GET'])]
    #[OA\Get(summary: 'Get my account\'s open opportunities that sleep. An opportunity sleeps when nothing happened to it for more than the given days, 14 by default, and no exchange linked to it is to come. Its activity is its opening, a move, a revision, or an exchange linked to it. The days are counted on the member\'s clock, which is UTC unless the request gives their time zone')]
    #[OA\Response(response: 200, description: 'The sleeping opportunities, the longest asleep first', content: new Model(type: SleepingOpportunitiesResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'An unknown time zone, a moment that is not one, or fewer than one day', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY, mapWhenEmpty: true)] SleepingOpportunitiesQuery $query): JsonResponse
    {
        return $this->jsonResponses->of($this->sleepingOpportunities->read($user, $query));
    }
}
