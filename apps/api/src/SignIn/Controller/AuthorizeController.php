<?php

declare(strict_types=1);

namespace App\SignIn\Controller;

use App\SignIn\OAuth\BackToTheAi;
use App\SignIn\OAuth\ClientMetadataDocuments;
use App\SignIn\OAuth\CognitoSignIn;
use App\SignIn\OAuth\Pkce;
use App\SignIn\OAuth\ProtectedResource;
use App\SignIn\OAuth\Seal;
use App\SignIn\OAuth\SealPurpose;
use App\SignIn\OAuth\UnknownClient;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The route is public and outside the API's contract (ADR 0157).
 */
final readonly class AuthorizeController
{
    public function __construct(
        private ClientMetadataDocuments $clients,
        private CognitoSignIn $cognito,
        private Seal $seal,
        private ProtectedResource $mcp,
    ) {
    }

    #[Route('/oauth/authorize', name: 'oauth_authorize', methods: ['GET'])]
    public function __invoke(Request $request): RedirectResponse
    {
        $query = $request->query;
        $this->checkTheRedirectOf($query->getString('client_id'), $query->getString('redirect_uri'));

        $refusal = $this->refusalOf($query);

        return null === $refusal ? $this->toTheSignInPage($query) : $this->backToTheAi($query, ...$refusal);
    }

    /**
     * @param InputBag<string> $query
     *
     * @return array{string, string}|null
     */
    private function refusalOf(InputBag $query): ?array
    {
        return match (true) {
            'code' !== $query->getString('response_type') => ['unsupported_response_type', 'Only the code response type is supported.'],
            Pkce::METHOD !== $query->getString('code_challenge_method'), '' === $query->getString('code_challenge') => ['invalid_request', 'A code challenge S256 is required.'],
            $query->has('resource') && $this->mcp->resource() !== $query->getString('resource') => ['invalid_target', 'The only resource is the Prospecter MCP server.'],
            default => null,
        };
    }

    private function checkTheRedirectOf(string $clientId, string $redirectUri): void
    {
        if (!$this->clients->of($clientId)->declares($redirectUri)) {
            throw UnknownClient::named($clientId, sprintf('it does not declare %s', $redirectUri));
        }
    }

    /**
     * @param InputBag<string> $query
     */
    private function backToTheAi(InputBag $query, string $error, string $description): RedirectResponse
    {
        return new RedirectResponse(BackToTheAi::at($query->getString('redirect_uri'), [
            'error' => $error,
            'error_description' => $description,
            'state' => $query->getString('state'),
        ]));
    }

    /**
     * @param InputBag<string> $query
     */
    private function toTheSignInPage(InputBag $query): RedirectResponse
    {
        $verifier = Pkce::newVerifier();
        $state = $this->seal->close([
            'client_id' => $query->getString('client_id'),
            'redirect_uri' => $query->getString('redirect_uri'),
            'code_challenge' => $query->getString('code_challenge'),
            'state' => $query->getString('state'),
            'verifier' => $verifier,
        ], SealPurpose::SignIn);

        return new RedirectResponse($this->cognito->pageFor($state, Pkce::challengeOf($verifier)));
    }
}
