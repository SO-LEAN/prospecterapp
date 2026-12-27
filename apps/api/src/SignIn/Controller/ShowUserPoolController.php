<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\Shared\JsonResponses;
use App\SignIn\Resource\UserPoolResource;
use App\SignIn\UserPool;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The route is public, because it is read before anyone signs in.
 */
#[OA\Tag('Sign-in')]
final readonly class ShowUserPoolController
{
    public function __construct(
        private UserPool $pool,
        #[Autowire(env: 'COGNITO_PUBLIC_ENDPOINT')]
        private string $publicEndpoint,
        private JsonResponses $jsonResponses,
    ) {
    }

    #[Route('/api/user-pool', name: 'api_user_pool', methods: ['GET'])]
    #[OA\Get(summary: 'Get where the members sign in: the Cognito user pool and the SPA\'s client', security: [])]
    #[OA\Response(response: 200, description: 'The user pool', content: new Model(type: UserPoolResource::class))]
    public function __invoke(): JsonResponse
    {
        return $this->jsonResponses->of(new UserPoolResource($this->pool->region, $this->pool->id(), $this->pool->clientId(), '' === $this->publicEndpoint ? null : $this->publicEndpoint));
    }
}
