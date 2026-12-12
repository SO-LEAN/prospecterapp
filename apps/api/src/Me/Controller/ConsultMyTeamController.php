<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\MyTeamComposition;
use App\Me\Resource\TeamResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemContent;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ConsultMyTeamController
{
    public function __construct(
        private MyTeamComposition $myTeamComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/team', name: 'api_me_team', methods: ['GET'])]
    #[OA\Get(summary: 'Get my team: the members of my account, in the order they were registered, with their roles.')]
    #[OA\Response(response: 200, description: 'My team', content: new Model(type: TeamResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a user', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user): JsonResponse
    {
        return $this->jsonResponses->of($this->myTeamComposition->read($user->memberId()));
    }
}
