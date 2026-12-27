<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\Credentials;
use App\SignIn\OAuth\AuthorizationServer;
use App\SignIn\OAuth\ProtectedResource;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * What the API asks the user pool for a member's credentials. Cognito's answers are scripted.
 */
class CredentialsTest extends TestCase
{
    private const string POOL = 'prospecter-test';
    private const string POOL_ID = 'eu-west-3_pool';
    private const string THE_MEMBER = '01900000-0000-7000-8000-000000000622';

    /** @var list<array{string, array<array-key, mixed>}> the operations asked, with their parameters */
    private array $asked = [];

    private Credentials $credentials;

    protected function setUp(): void
    {
        $cognito = new MockHandler();
        $cognito->append($this->answer(...), $this->answer(...));
        $client = new CognitoIdentityProviderClient(['region' => 'eu-west-3', 'credentials' => ['key' => 'test', 'secret' => 'test'], 'handler' => $cognito]);
        $this->credentials = new Credentials($client, new UserPool($client, $this->knownPool(), self::POOL, 'eu-west-3', 'https://keys.test/%s', new AuthorizationServer(new ProtectedResource('api.test'))));
    }

    public function testSigningAMemberOutEverywhereEndsEachOfTheirSessions(): void
    {
        $this->credentials->signOutEverywhere(self::THE_MEMBER);

        $this->assertSame([['AdminUserGlobalSignOut', ['UserPoolId' => self::POOL_ID, 'Username' => self::THE_MEMBER]]], $this->asked);
    }

    public function testRevokingAMemberSignsThemOutEverywhereAndKeepsTheirUserEnabled(): void
    {
        $this->credentials->revoke(self::THE_MEMBER);

        $this->assertSame([['AdminUserGlobalSignOut', ['UserPoolId' => self::POOL_ID, 'Username' => self::THE_MEMBER]]], $this->asked);
    }

    private function answer(CommandInterface $command): Result
    {
        $this->asked[] = [$command->getName(), array_filter($command->toArray(), static fn (string $key): bool => !str_starts_with($key, '@'), ARRAY_FILTER_USE_KEY)];

        return new Result([]);
    }

    /**
     * The pool, as the API caches it once found.
     */
    private function knownPool(): ArrayAdapter
    {
        $cache = new ArrayAdapter();
        $cache->get(sprintf('user_pool.%s.id', self::POOL), static fn (): string => self::POOL_ID);

        return $cache;
    }
}
