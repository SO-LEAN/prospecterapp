<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\OpportunityVoter;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Resource\ProblemContent;
use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\EraseOpportunity\EraseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Opportunities')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class EraseOpportunityController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/opportunities/{id}', name: 'api_opportunities_erase', requirements: ['id' => Requirement::UUID], methods: ['DELETE'])]
    #[IsGranted(OpportunityVoter::ACCESS, subject: 'opportunity')]
    #[OA\Delete(summary: 'Erase an opportunity, open or closed')]
    #[OA\Response(response: 204, description: 'Erased')]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'Unknown opportunity, or an opportunity of another account', content: new ProblemContent())]
    public function __invoke(OpportunitySheet $opportunity, #[CurrentUser] User $user): Response
    {
        $this->commandBus->dispatch(new EraseOpportunity(memberId: $user->memberId(), opportunityId: $opportunity->id, executedAt: $this->clock->now()));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
