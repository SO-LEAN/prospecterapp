<?php

declare(strict_types=1);

namespace App\SignIn\OAuth;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The addresses use the API's host without a worktree's port, because the member types them that way in their AI.
 */
final readonly class ProtectedResource
{
    public function __construct(
        #[Autowire(param: 'app_api_host')]
        private string $apiHost,
    ) {
    }

    public function resource(): string
    {
        return $this->authorizationServer().'/mcp';
    }

    public function authorizationServer(): string
    {
        return 'https://'.$this->apiHost;
    }
}
