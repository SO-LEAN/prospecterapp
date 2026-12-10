<?php

declare(strict_types=1);

namespace App\Prospecting\Controller;

use App\Prospecting\Input\EstablishmentSearchQuery;
use App\Prospecting\Presenter\EstablishmentsPresenter;
use App\Prospecting\Resource\EstablishmentsResource;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Organization\FindEstablishments\FindEstablishments;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Organizations')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class FindEstablishmentsController
{
    public function __construct(
        #[Target]
        private QueryHandler $findEstablishments,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/establishments', name: 'api_establishments_find', methods: ['GET'])]
    #[OA\Get(summary: 'The company directory\'s establishments named like the organization I am about to prospect, to fill its identity, its address and its SIRET')]
    #[OA\Response(response: 200, description: 'The proposed establishments, the closest names first', content: new Model(type: EstablishmentsResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a prospector', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 422, description: 'No name to search', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 503, description: 'The company directory does not answer for now (`directoryUnreachable`)', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[MapQueryString(validationFailedStatusCode: 422)] EstablishmentSearchQuery $query): JsonResponse
    {
        $presenter = new EstablishmentsPresenter();
        $this->findEstablishments->__invoke(new FindEstablishments($query->name), $presenter);

        return $this->jsonResponses->of($presenter->resource);
    }
}
