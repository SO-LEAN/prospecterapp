<?php

declare(strict_types=1);

namespace App\Prospecting\Controller;

use App\Organizations\Resource\TaggedOrganizationListResource;
use App\Organizations\TaggedOrganizationsComposition;
use App\Prospecting\Input\TaggedOrganizationListQuery;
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

/**
 * Searches the organizations that carry every chosen tag. `TaggedOrganizationsComposition` composes the answer. Every
 * prospector may search by tags, because tags are not personal data.
 */
#[OA\Tag('Organizations')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class SearchOrganizationsByTagsController
{
    public function __construct(private TaggedOrganizationsComposition $organizations, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/tagged-organizations', name: 'api_organizations_search_by_tags', methods: ['GET'])]
    #[OA\Get(summary: 'Search the organizations that my account prospects and that carry every chosen tag, say where my account stands with each one, and count them. A tag may be put by hand, or set by where they are or by their prospecting status')]
    #[OA\Response(response: 200, description: 'A slice of organizations in the order asked for, most recent first by default. The link next leads to the next slice', content: new Model(type: TaggedOrganizationListResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'No tag, more than five, one that makes no tag, an unknown query parameter, or an invalid value', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user, #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] TaggedOrganizationListQuery $query = new TaggedOrganizationListQuery()): JsonResponse
    {
        return $this->jsonResponses->of($this->organizations->search($user->memberId(), $user->accountId(), $query));
    }
}
