<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\Input\StageInput;
use App\Opportunities\OpportunityComposition;
use App\Opportunities\OpportunityVoter;
use App\Opportunities\Resource\OpportunityResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\MoveOpportunity\MoveOpportunity;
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
final readonly class MoveOpportunityController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private OpportunityComposition $opportunities,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/opportunities/{id}/stage', name: 'api_opportunities_move', requirements: ['id' => Requirement::UUID], methods: ['PATCH'])]
    #[IsGranted(OpportunityVoter::ACCESS, subject: 'opportunity')]
    #[OA\Patch(summary: 'Move an open opportunity to another stage, forward or back')]
    #[OA\Response(response: 200, description: 'The moved opportunity', content: new Model(type: OpportunityResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown opportunity, or an opportunity of another account', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A closed opportunity (`closedOpportunity`), an unknown stage (`unknownStage`), or won or lost given as a stage (`closingIsNotAMove`)', content: new ProblemContent())]
    public function __invoke(OpportunitySheet $opportunity, #[MapRequestPayload] StageInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new MoveOpportunity(memberId: $user->memberId(), opportunityId: $opportunity->id, stage: $input->stage, executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->opportunities->read($user->memberId(), $opportunity->id));
    }
}
