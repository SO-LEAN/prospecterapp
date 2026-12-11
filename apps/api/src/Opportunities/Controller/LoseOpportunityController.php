<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\Input\LossInput;
use App\Opportunities\OpportunityComposition;
use App\Opportunities\OpportunityVoter;
use App\Opportunities\Resource\OpportunityResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunity\LoseOpportunity;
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
final readonly class LoseOpportunityController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private OpportunityComposition $opportunities,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/opportunities/{id}/lost', name: 'api_opportunities_lose', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsGranted(OpportunityVoter::ACCESS, subject: 'opportunity')]
    #[OA\Post(summary: 'Lose an open opportunity, for a reason')]
    #[OA\Response(response: 200, description: 'The lost opportunity', content: new Model(type: OpportunityResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown opportunity, or an opportunity of another account', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'A closed opportunity (`closedOpportunity`), no reason (`lossWithoutReason`), or a comment too long', content: new ProblemContent())]
    public function __invoke(OpportunitySheet $opportunity, #[MapRequestPayload] LossInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new LoseOpportunity(memberId: $user->memberId(), opportunityId: $opportunity->id, reason: $input->reason, comment: $input->comment, executedAt: $this->clock->now()));

        return $this->jsonResponses->of($this->opportunities->read($user->memberId(), $opportunity->id));
    }
}
