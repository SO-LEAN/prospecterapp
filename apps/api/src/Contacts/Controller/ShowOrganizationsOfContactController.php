<?php

declare(strict_types=1);

namespace App\Contacts\Controller;

use App\Contacts\OrganizationsOfContactPresenter;
use App\Contacts\Resource\OrganizationsOfContactResource;
use App\Security\User;
use App\Shared\ImageResourceFactory;
use App\Shared\JsonResponses;
use App\Shared\Links;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Contact\ConsultOrganizationsOfContacts\ConsultOrganizationsOfContacts;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('Contacts')]
#[IsGranted('ROLE_PROSPECTOR')]
final readonly class ShowOrganizationsOfContactController
{
    public function __construct(#[Target] private QueryHandler $consultOrganizationsOfContacts, private Links $links, private ImageResourceFactory $images, private JsonResponses $jsonResponses)
    {
    }

    #[Route('/api/contacts/{id}/organizations', name: 'api_contacts_organizations', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'List the organizations of my organization that the contact works for')]
    #[OA\Response(response: 200, description: 'The contact\'s organizations', content: new Model(type: OrganizationsOfContactResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a prospector', content: new Model(type: ProblemResource::class))]
    public function __invoke(string $id, #[CurrentUser] User $user): JsonResponse
    {
        $presenter = new OrganizationsOfContactPresenter($id, $this->links, $this->images);
        $this->consultOrganizationsOfContacts->__invoke(new ConsultOrganizationsOfContacts($user->memberId(), [$id]), $presenter);

        return $this->jsonResponses->of($presenter->resource);
    }
}
