<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\Input\SalesCalendarQuery;
use App\Me\MySalesCalendarReader;
use App\Me\Resource\SalesCalendarResource;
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

#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ConsultMySalesCalendarController
{
    public function __construct(
        private MySalesCalendarReader $mySalesCalendarReader,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/sales-calendar', name: 'api_me_sales_calendar', methods: ['GET'])]
    #[OA\Get(summary: 'Get my account\'s sales calendar over a year or a month: the public holidays of its region, a weekend one included, and the likely bridges. The account\'s postal code gives the region: Alsace-Moselle adds Good Friday and Saint Stephen\'s Day')]
    #[OA\Response(response: 200, description: 'My sales calendar', content: new Model(type: SalesCalendarResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a user', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'Invalid period: a missing year, a year outside 2000 to 2100, or a month outside 1 to 12', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY, mapWhenEmpty: true)] SalesCalendarQuery $period): JsonResponse
    {
        return $this->jsonResponses->of($this->mySalesCalendarReader->read($user->memberId(), $period->year(), $period->month));
    }
}
