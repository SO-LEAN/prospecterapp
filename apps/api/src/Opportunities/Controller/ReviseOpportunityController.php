<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\Input\OpportunityRevisionInput;
use App\Opportunities\OpportunityComposition;
use App\Opportunities\OpportunityVoter;
use App\Opportunities\Resource\OpportunityResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Opportunities')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ReviseOpportunityController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private OpportunityComposition $opportunities,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/opportunities/{id}', name: 'api_opportunities_revise', requirements: ['id' => Requirement::UUID], methods: ['PATCH'])]
    #[IsGranted(OpportunityVoter::ACCESS, subject: 'opportunity')]
    #[OA\Patch(summary: 'Correct an opportunity\'s name, end client, interlocutor, engagement and notes. What is left out is taken off')]
    #[OA\Response(response: 200, description: 'The corrected opportunity', content: new Model(type: OpportunityResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown opportunity, or an opportunity of another account', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'No name, an interlocutor who is not a contact of its organization, a daily rate or a duration below one, a day that is not a date, or notes of more than 5,000 characters', content: new ProblemContent())]
    public function __invoke(OpportunitySheet $opportunity, #[MapRequestPayload] OpportunityRevisionInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch($input->revisionOf($user->memberId(), $opportunity->id, $this->clock->now()));

        return $this->jsonResponses->of($this->opportunities->read($user->memberId(), $opportunity->id));
    }
}
