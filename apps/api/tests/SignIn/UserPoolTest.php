<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\OAuth\AuthorizationServer;
use App\SignIn\OAuth\ProtectedResource;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\MockHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * On AWS, the API is given the ids of its pool and its clients, and never looks for them: a new instance then starts
 * without asking Cognito. A call to Cognito would find the mock's queue empty.
 */
final class UserPoolTest extends TestCase
{
    private const string POOL_ID = 'eu-west-3_configured';

    public function testTheConfiguredPoolIsUsedWithoutLookingForIt(): void
    {
        $this->assertSame('https://cognito-idp.eu-west-3.amazonaws.com/eu-west-3_configured', $this->configuredPool(new MockHandler())->issuer());
    }

    public function testAConfiguredClientIsUsedWithoutLookingForIt(): void
    {
        $this->assertSame('configured-front', $this->configuredPool(new MockHandler())->clientId());
    }

    private function configuredPool(MockHandler $cognitoAnswers): UserPool
    {
        $cognito = new CognitoIdentityProviderClient(['region' => 'eu-west-3', 'credentials' => ['key' => 'test', 'secret' => 'test'], 'handler' => $cognitoAnswers]);

        return new UserPool($cognito, new ArrayAdapter(), 'prospecter-test', 'eu-west-3', 'https://keys.test/%s', new AuthorizationServer(new ProtectedResource('api.test')), self::POOL_ID, [UserPool::CLIENT_NAME => 'configured-front']);
    }
}
