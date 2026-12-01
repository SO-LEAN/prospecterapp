<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\MyPlatformsReader;
use App\Me\Resource\PlatformsResource;
use App\Security\User;
use App\Shared\JsonResponses;
use App\Shared\Resource\ProblemResource;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag('My account')]
#[IsGranted('ROLE_USER')]
final readonly class ConsultMyPlatformsController
{
    public function __construct(
        private MyPlatformsReader $myPlatformsReader,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me/platforms', name: 'api_me_platforms', methods: ['GET'])]
    #[OA\Get(summary: 'Get my prospecting platforms, in my order. I alone read them.')]
    #[OA\Response(response: 200, description: 'My platforms', content: new Model(type: PlatformsResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token')]
    #[OA\Response(response: 403, description: 'The signed-in user is not a user', content: new Model(type: ProblemResource::class))]
    public function __invoke(#[CurrentUser] User $user): JsonResponse
    {
        return $this->jsonResponses->of($this->myPlatformsReader->read($user->memberId()));
    }
}
