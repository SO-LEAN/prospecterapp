<?php

declare(strict_types=1);

namespace App\Opportunities\Controller;

use App\Opportunities\Input\OpportunityInput;
use App\Opportunities\OpportunityComposition;
use App\Opportunities\Resource\OpportunityResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\Identities;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Opportunities')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class OpenOpportunityController
{
    public function __construct(
        private CommandBus $commandBus,
        private Identities $identities,
        private ClockInterface $clock,
        private OpportunityComposition $opportunities,
        private JsonResponses $jsonResponses,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[Route('/api/opportunities', name: 'api_opportunities_open', methods: ['POST'])]
    #[OA\Post(summary: 'Open an opportunity with an organization, or from an exchange with one. It starts at the discovery stage')]
    #[OA\Response(response: 201, description: 'The opened opportunity', content: new Model(type: OpportunityResource::class), headers: [new OA\Header(header: 'Location', description: 'The opened opportunity', schema: new OA\Schema(type: 'string'))])]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new ProblemContent())]
    #[OA\Response(response: 404, description: 'An organization, an exchange or a member unknown to my account', content: new ProblemContent())]
    #[OA\Response(response: 422, description: 'No name, no organization, an exchange with no organization, an interlocutor who is not a contact of the organization, a daily rate or a duration below one, or a day that is not a date', content: new ProblemContent())]
    public function __invoke(#[MapRequestPayload] OpportunityInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $id = $this->identities->next();
        $this->commandBus->dispatch($input->openingOf($user->memberId(), $id, $this->clock->now()));

        return $this->jsonResponses->of($this->opportunities->read($user->memberId(), $id), Response::HTTP_CREATED, ['Location' => $this->urlGenerator->generate('api_opportunities_show', ['id' => $id])]);
    }
}
