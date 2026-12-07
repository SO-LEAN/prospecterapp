<?php

declare(strict_types=1);

namespace App\Prospecting\Controller;

use App\Organizations\OrganizationsToLocateComposition;
use App\Organizations\Resource\OrganizationsToLocateResource;
use App\Prospecting\Input\OrganizationsToLocateQuery;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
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
final readonly class ListOrganizationsToLocateController
{
    public function __construct(private OrganizationsToLocateComposition $organizationsToLocate, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/organizations-to-locate', name: 'api_organizations_to_locate', methods: ['GET'])]
    #[OA\Get(summary: 'List the organizations that my account prospects and that the map cannot place, with how many there are')]
    #[OA\Response(response: 200, description: 'A slice of organizations without a geo point, most recent first, and their count as Reporting keeps it. The `next` link leads to the next slice', content: new Model(type: OrganizationsToLocateResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a prospector', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 422, description: 'An unknown query parameter, or an invalid value', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] OrganizationsToLocateQuery $query = new OrganizationsToLocateQuery()): JsonResponse
    {
        return $this->jsonResponses->of($this->organizationsToLocate->read($user->memberId(), $query->after));
    }
}
