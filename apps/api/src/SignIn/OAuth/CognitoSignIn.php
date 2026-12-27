<?php

declare(strict_types=1);

namespace App\SignIn\OAuth;

use App\SignIn\UserPool;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class CognitoSignIn
{
    public function __construct(
        private UserPool $pool,
        private AuthorizationServer $authorizationServer,
        #[Autowire(env: 'COGNITO_SIGN_IN_URL')]
        private string $signInUrl,
    ) {
    }

    public function pageFor(string $state, string $codeChallenge): string
    {
        return $this->signInUrl.'/oauth2/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $this->pool->mcpClientId(),
            'redirect_uri' => $this->authorizationServer->callbackEndpoint(),
            'scope' => 'openid',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => Pkce::METHOD,
        ]);
    }
}
