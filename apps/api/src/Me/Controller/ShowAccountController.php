<?php

declare(strict_types=1);

namespace App\Me\Controller;

use App\Me\MyAccountComposition;
use App\Me\Resource\AccountResource;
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
final readonly class ShowAccountController
{
    public function __construct(
        private MyAccountComposition $myAccountComposition,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/me', name: 'api_me_show', methods: ['GET'])]
    #[OA\Get(summary: 'Get my account and my organization')]
    #[OA\Response(response: 200, description: 'My account', content: new Model(type: AccountResource::class))]
    #[OA\Response(response: 401, description: 'Missing or invalid access token, or a member removed from their account (reason removedMember)', content: new ProblemContent())]
    #[OA\Response(response: 403, description: 'The signed-in user is not a user, or a person whose sign-up is refused (reason signUpRefused)', content: new ProblemContent())]
    public function __invoke(#[CurrentUser] User $user): JsonResponse
    {
        return $this->jsonResponses->of($this->myAccountComposition->read($user->memberId()));
    }
}
