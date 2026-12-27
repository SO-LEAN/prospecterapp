<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\OpportunityComposition;
use App\Opportunities\Resource\OpportunityListResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Opportunities')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ShowContactOpportunitiesController
{
    public function __construct(private OpportunityComposition $opportunities, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/contacts/{id}/opportunities', name: 'api_contacts_opportunities', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Get the opportunities that name the contact as their interlocutor, closed ones included')]
    #[OA\Response(response: 200, description: 'The contact\'s opportunities', content: new Model(type: OpportunityListResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Not a contact of my account (`unknownContact`)', content: new ProblemContent())]
    public function __invoke(string $id, #[CurrentUser] User $user): JsonResponse
    {
        return $this->jsonResponses->of($this->opportunities->ofContact($user->memberId(), $id));
    }
}
