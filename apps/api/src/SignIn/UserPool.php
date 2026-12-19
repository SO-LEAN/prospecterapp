<?php

declare(strict_types=1);

namespace App\SignIn;

use App\Shared\Typed;
use App\SignIn\OAuth\AuthorizationServer;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * The Cognito user pool that the members sign in with (ADR 0052), and its clients. One client is the SPA. Another one
 * is for the AIs, which sign their member in through the API's facade (ADR 0157). The last one signs a person up, and
 * nobody signs in through it. Only the API knows these two clients' secrets. On AWS, the API is given the pool's id and
 * its clients' ids, so a new instance does not look for them. Locally, MiniStack makes random ids: the API finds the
 * pool and its clients by name, and caches their ids. The API reads the secrets from Cognito and caches them. A member
 * is a user named after their member id, who signs in with their alias's email. The group `super_administrators` holds
 * the members who validate the sign-ups (ADR 0262).
 */
final readonly class UserPool
{
    public const string CLIENT_NAME = 'prospecter-front';
    public const string MCP_CLIENT_NAME = 'prospecter-mcp';
    public const string SIGN_UP_CLIENT_NAME = 'prospecter-sign-up';
    public const array CLIENT_NAMES_OF_THE_MCP_SERVER = [self::CLIENT_NAME, self::MCP_CLIENT_NAME];
    public const array CLIENT_NAMES = [...self::CLIENT_NAMES_OF_THE_MCP_SERVER, self::SIGN_UP_CLIENT_NAME];
    public const int PASSWORD_MINIMUM_LENGTH = 8;
    public const string SUPER_ADMINISTRATORS = 'super_administrators';
    private const string CODE_EMAIL_SUBJECT = 'Votre code Prospecter';
    private const string CODE_EMAIL_MESSAGE = 'Votre code Prospecter : {####}';
    private const int LIST_SIZE = 60;

    /**
     * @param array<string, string> $configuredClientIds the clients' ids by name
     */
    public function __construct(
        private CognitoIdentityProviderClient $cognito,
        private CacheInterface $cache,
        public string $name,
        public string $region,
        private string $keysUrl,
        private AuthorizationServer $authorizationServer,
        private string $configuredId = '',
        private array $configuredClientIds = [],
    ) {
    }

    public function id(): string
    {
        if ('' !== $this->configuredId) {
            return $this->configuredId;
        }

        return $this->cache->get($this->cacheKey('id'), fn (): string => $this->foundId() ?? throw new \LogicException(sprintf('No user pool "%s": run app:user-pool:recreate', $this->name)));
    }

    public function clientId(): string
    {
        return $this->clientIdNamed(self::CLIENT_NAME);
    }

    public function mcpClientId(): string
    {
        return $this->clientIdNamed(self::MCP_CLIENT_NAME);
    }

    public function signUpClientId(): string
    {
        return $this->clientIdNamed(self::SIGN_UP_CLIENT_NAME);
    }

    public function signUpClientSecret(): string
    {
        return $this->cache->get($this->cacheKey('sign-up-secret'), fn (): string => $this->secretOf($this->signUpClientId()));
    }

    public function clientIdNamed(string $name): string
    {
        return $this->configuredClientIds[$name] ?? $this->cache->get($this->cacheKey('client.'.$name), fn (): string => $this->clientNamed($name, $this->id()));
    }

    public function mcpClientSecret(): string
    {
        return $this->cache->get($this->cacheKey('mcp-secret'), fn (): string => $this->secretOf($this->mcpClientId()));
    }

    /**
     * The issuer that the pool's tokens name. It is the same locally and on AWS.
     */
    public function issuer(): string
    {
        return sprintf('https://cognito-idp.%s.amazonaws.com/%s', $this->region, $this->id());
    }

    /**
     * Where the public keys that sign the tokens are published (JWKS).
     */
    public function keysUrl(): string
    {
        return sprintf($this->keysUrl, $this->id());
    }

    /**
     * Drops the pool and its users, and creates it empty with its client.
     */
    public function recreate(): void
    {
        $foundId = $this->foundId();

        if (null !== $foundId) {
            $this->cognito->deleteUserPool(['UserPoolId' => $foundId]);
        }

        $this->cache->delete($this->cacheKey('id'));
        $this->cache->delete($this->cacheKey('client.'.self::CLIENT_NAME));
        $this->cache->delete($this->cacheKey('client.'.self::MCP_CLIENT_NAME));
        $this->cache->delete($this->cacheKey('mcp-secret'));
        $this->cache->delete($this->cacheKey('client.'.self::SIGN_UP_CLIENT_NAME));
        $this->cache->delete($this->cacheKey('sign-up-secret'));
        $this->create();
    }

    private function create(): void
    {
        $created = $this->cognito->createUserPool([
            'PoolName' => $this->name,
            'AliasAttributes' => ['email'],
            'Policies' => ['PasswordPolicy' => [
                'MinimumLength' => self::PASSWORD_MINIMUM_LENGTH,
                'RequireUppercase' => false,
                'RequireLowercase' => false,
                'RequireNumbers' => false,
                'RequireSymbols' => false,
            ]],
            // A person signs up alone through the API: Cognito emails them a code, which verifies their email
            'AdminCreateUserConfig' => ['AllowAdminCreateUserOnly' => false],
            'AutoVerifiedAttributes' => ['email'],
            // A member signs in with their current email until they verify the new one with the code emailed to it
            'UserAttributeUpdateSettings' => ['AttributesRequireVerificationBeforeUpdate' => ['email']],
            'AccountRecoverySetting' => ['RecoveryMechanisms' => [['Priority' => 1, 'Name' => 'verified_email']]],
            'VerificationMessageTemplate' => [
                'DefaultEmailOption' => 'CONFIRM_WITH_CODE',
                'EmailSubject' => self::CODE_EMAIL_SUBJECT,
                'EmailMessage' => self::CODE_EMAIL_MESSAGE,
            ],
        ]);
        $id = Typed::string(Typed::document($created['UserPool'])['Id']);

        // A member may add a code from an authenticator app (TOTP) to their password, as Terraform sets it on AWS.
        $this->cognito->setUserPoolMfaConfig([
            'UserPoolId' => $id,
            'MfaConfiguration' => 'OPTIONAL',
            'SoftwareTokenMfaConfiguration' => ['Enabled' => true],
        ]);

        // The SPA signs in by SRP and refreshes its tokens. Only the API, with its credentials, signs in by password (commands, tests).
        $this->cognito->createUserPoolClient([
            'UserPoolId' => $id,
            'ClientName' => self::CLIENT_NAME,
            'ExplicitAuthFlows' => ['ALLOW_USER_SRP_AUTH', 'ALLOW_REFRESH_TOKEN_AUTH', 'ALLOW_ADMIN_USER_PASSWORD_AUTH'],
            'PreventUserExistenceErrors' => 'ENABLED',
        ]);

        // The AIs sign in on Cognito's sign-in page, with the authorization code and PKCE, through the API's facade.
        $this->cognito->createUserPoolClient([
            'UserPoolId' => $id,
            'ClientName' => self::MCP_CLIENT_NAME,
            'GenerateSecret' => true,
            'ExplicitAuthFlows' => ['ALLOW_REFRESH_TOKEN_AUTH'],
            'AllowedOAuthFlowsUserPoolClient' => true,
            'AllowedOAuthFlows' => ['code'],
            'AllowedOAuthScopes' => ['openid'],
            'CallbackURLs' => [$this->authorizationServer->callbackEndpoint()],
            'SupportedIdentityProviders' => ['COGNITO'],
            'EnableTokenRevocation' => true,
            'PreventUserExistenceErrors' => 'ENABLED',
        ]);

        // The API alone signs a person up, with the secret only it knows. Nobody signs in through this client.
        $this->cognito->createUserPoolClient([
            'UserPoolId' => $id,
            'ClientName' => self::SIGN_UP_CLIENT_NAME,
            'GenerateSecret' => true,
            'ExplicitAuthFlows' => [],
            'PreventUserExistenceErrors' => 'ENABLED',
        ]);

        $this->cognito->createGroup(['UserPoolId' => $id, 'GroupName' => self::SUPER_ADMINISTRATORS]);
    }

    private function foundId(): ?string
    {
        $nextToken = null;

        do {
            $result = $this->cognito->listUserPools(['MaxResults' => self::LIST_SIZE, ...(null === $nextToken ? [] : ['NextToken' => $nextToken])]);

            $pool = array_find(Typed::documents($result['UserPools'] ?? []), fn (array $pool): bool => $this->name === $pool['Name']);

            if (null !== $pool) {
                return Typed::string($pool['Id']);
            }

            $nextToken = Typed::stringOrNull($result['NextToken'] ?? null);
        } while (null !== $nextToken);

        return null;
    }

    private function clientNamed(string $name, string $poolId): string
    {
        $clients = $this->cognito->listUserPoolClients(['UserPoolId' => $poolId, 'MaxResults' => self::LIST_SIZE])['UserPoolClients'] ?? [];
        $client = array_find(Typed::documents($clients), static fn (array $client): bool => $name === $client['ClientName']);

        return null === $client ? throw new \LogicException(sprintf('No client "%s" in the user pool "%s"', $name, $this->name)) : Typed::string($client['ClientId']);
    }

    private function secretOf(string $clientId): string
    {
        return Typed::string(Typed::document($this->cognito->describeUserPoolClient(['UserPoolId' => $this->id(), 'ClientId' => $clientId])['UserPoolClient'])['ClientSecret']);
    }

    private function cacheKey(string $what): string
    {
        return sprintf('user_pool.%s.%s', $this->name, $what);
    }
}
