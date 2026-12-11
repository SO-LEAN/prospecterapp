<?php

declare(strict_types=1);

namespace App\Prospecting\Controller;

use App\Organizations\OrganizationSearchComposition;
use App\Organizations\Resource\OrganizationListResource;
use App\Prospecting\Input\OrganizationListQuery;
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

#[OA\Tag('Organizations')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class SearchOrganizationsController
{
    public function __construct(private OrganizationSearchComposition $organizations, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/organizations', name: 'api_organizations_search', methods: ['GET'])]
    #[OA\Get(summary: 'Search the organizations that my account prospects, by corporate name, email, city or contact name, and say where my account stands with each one')]
    #[OA\Response(response: 200, description: 'A slice of organizations in the order asked for, most recent first by default. The link next leads to the next slice', content: new Model(type: OrganizationListResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'An unknown query parameter, or an invalid value', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] OrganizationListQuery $query = new OrganizationListQuery()): JsonResponse
    {
        return $this->jsonResponses->of($this->organizations->search($user->memberId(), $query));
    }
}
