<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\MyAccountComposition;
use App\Me\Resource\AccountResource;
use App\Security\User;
use App\Shared\CommandBus;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Prospecter\Core\Accounts\Application\Account\RemoveMyOrganizationLogo\RemoveMyOrganizationLogo;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class RemoveMyOrganizationLogoController
{
    public function __construct(
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private MyAccountComposition $myAccountComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/organization/logo', name: 'api_me_remove_organization_logo', methods: ['DELETE'])]
    #[OA\Delete(summary: 'Remove my organization\'s logo')]
    #[OA\Response(response: 200, description: 'My account, its organization without a logo', content: new Model(type: AccountResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in member does not administer their account (administratorsOnly)', content: new Model(type: ProblemResource::class))]
    #[OA\Response(response: 409, description: 'My organization has no logo (no removeMyOrganizationLogo link)', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[CurrentUser] User $user): JsonResponse
    {
        $this->commandBus->dispatch(new RemoveMyOrganizationLogo($user->memberId(), $this->clock->now()));

        return $this->jsonResponses->of($this->myAccountComposition->read($user->memberId()));
    }
}
