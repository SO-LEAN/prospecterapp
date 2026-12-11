<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\OpportunityComposition;
use App\Opportunities\OpportunityVoter;
use App\Opportunities\Resource\OpportunityResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Opportunities')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ShowOpportunityController
{
    public function __construct(private OpportunityComposition $opportunities, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/opportunities/{id}', name: 'api_opportunities_show', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(OpportunityVoter::ACCESS, subject: 'opportunity')]
    #[OA\Get(summary: 'Get an opportunity of my account, its timeline, and what can be done with it')]
    #[OA\Response(response: 200, description: 'The opportunity', content: new Model(type: OpportunityResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown opportunity, or an opportunity of another account', content: new ProblemContent())]
    public function __invoke(OpportunitySheet $opportunity, #[CurrentUser] User $user): JsonResponse
    {
        return $this->jsonResponses->of($this->opportunities->read($user->memberId(), $opportunity->id));
    }
}
