<?php

declare(strict_types=1);

namespace App\Prospecting\Controller;

use App\Prospecting\OrganizationVoter;
use App\Prospecting\Presenter\DirectoryComparisonPresenter;
use App\Prospecting\Resource\DirectoryComparisonResource;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory\CompareWithDirectory;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Organizations')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class CompareWithDirectoryController
{
    public function __construct(
        #[Target]
        private QueryHandler $compareWithDirectory,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/organizations/{id}/directory-comparison', name: 'api_organizations_directory_comparison', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(OrganizationVoter::ACCESS, subject: 'organization')]
    #[OA\Get(summary: 'The organization compared, field by field, with an establishment of the company directory: the one with the SIRET given, or else the one with the organization\'s SIRET')]
    #[OA\Parameter(name: 'siret', in: 'query', description: 'The SIRET of the establishment chosen. Without it, the organization\'s own SIRET')]
    #[OA\Response(response: 200, description: 'Each field the directory gives, beside the organization\'s, and how they differ', content: new Model(type: DirectoryComparisonResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a prospector', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 404, description: 'Unknown organization, or one that my account neither owns nor prospects; or an establishment the directory does not know (`unknownEstablishment`)', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 422, description: 'An invalid SIRET, or no SIRET at all (`noEstablishmentToCompare`)', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 503, description: 'The company directory does not answer for now (`directoryUnreachable`)', content: new Model(type: ProblemResource::class))]
    public function __invoke(OrganizationSheet $organization, #[MapQueryParameter] ?string $siret = null): JsonResponse
    {
        $presenter = new DirectoryComparisonPresenter();
        $this->compareWithDirectory->__invoke(new CompareWithDirectory($organization->id, $siret), $presenter);

        return $this->jsonResponses->of($presenter->resource);
    }
}
