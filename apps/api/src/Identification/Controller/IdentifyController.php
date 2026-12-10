<?php

declare(strict_types=1);

namespace App\Identification\Controller;

use App\Identification\IdentificationsPresenter;
use App\Identification\Input\IdentificationInput;
use App\Identification\Resource\IdentificationsResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tells which persons and organizations the account already knows, while a creation form is typed (ADR 0173). It is
 * a reading on `POST`, so that the clues travel in the body and no e-mail address reaches a logged URL.
 */
#[OA\Tag('Identification')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class IdentifyController
{
    public function __construct(#[Target] private QueryHandler $identifyPersonsAndOrganizations, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/identifications', name: 'api_identifications_identify', methods: ['POST'])]
    #[OA\Post(summary: 'Find which persons and organizations my organization already knows, before I create any. Nothing is written. A person is identified by a link, an email or a mobile number, then by their first and last names. Without the right to manage personal data, a person is identified by their names only. An organization is identified by its SIRET, a link, its website, its email or an email domain, then by its name')]
    #[OA\Response(response: 200, description: 'Each person and each organization, in the order given: known (one candidate), new (none) or to confirm (several candidates)', content: new Model(type: IdentificationsResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'Not a prospector', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 422, description: 'Invalid clues, or more than a hundred persons or organizations', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[MapRequestPayload] IdentificationInput $input, #[CurrentUser] User $user): JsonResponse
    {
        $presenter = new IdentificationsPresenter();
        $this->identifyPersonsAndOrganizations->__invoke($input->queryOf($user->memberId()), $presenter);

        return $this->jsonResponses->of($presenter->resource);
    }
}
