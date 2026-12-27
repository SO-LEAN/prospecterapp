<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\OpportunityComposition;
use App\Opportunities\Resource\OpportunityListResource;
use App\Prospecting\OrganizationVoter;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Opportunities')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ShowOrganizationOpportunitiesController
{
    public function __construct(private OpportunityComposition $opportunities, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/organizations/{id}/opportunities', name: 'api_organizations_opportunities', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(OrganizationVoter::ACCESS, subject: 'organization')]
    #[OA\Get(summary: 'Get the organization\'s opportunities, closed ones included: those it deals in, and those it is the end client of, through the IT services company that brings them')]
    #[OA\Response(response: 200, description: 'The organization\'s opportunities', content: new Model(type: OpportunityListResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown organization, or an organization of another account', content: new ProblemContent())]
    public function __invoke(OrganizationSheet $organization, #[CurrentUser] User $user): JsonResponse
    {
        return $this->jsonResponses->of($this->opportunities->ofOrganization($user->memberId(), $organization->id));
    }
}
