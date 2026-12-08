<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\OAuth\AuthorizationServer;
use App\SignIn\OAuth\ProtectedResource;
use App\SignIn\SignUpCodeRefused;
use App\SignIn\SignUps;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Aws\Command;
use Aws\MockHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * What Cognito's refusals of a sign-up's code become. MiniStack's pool checks no code, so its answers are scripted.
 */
class SignUpsTest extends TestCase
{
    private const string POOL = 'prospecter-test';

    private MockHandler $cognito;
    private SignUps $signUps;

    protected function setUp(): void
    {
        $this->cognito = new MockHandler();
        $client = new CognitoIdentityProviderClient(['region' => 'eu-west-3', 'credentials' => ['key' => 'test', 'secret' => 'test'], 'handler' => $this->cognito]);
        $this->signUps = new SignUps($client, new UserPool($client, $this->knownPool(), self::POOL, 'eu-west-3', 'https://keys.test/%s', new AuthorizationServer(new ProtectedResource('api.test'))));
    }

    /**
     * @return iterable<string, array{string, SignUpCodeRefused}>
     */
    public static function refusals(): iterable
    {
        yield 'a wrong code' => ['CodeMismatchException', SignUpCodeRefused::mismatch()];
        yield 'a sign-up Cognito does not know' => ['UserNotFoundException', SignUpCodeRefused::mismatch()];
        yield 'an expired code' => ['ExpiredCodeException', SignUpCodeRefused::expired()];
    }

    #[DataProvider('refusals')]
    public function testCognitosRefusalOfTheCodeIsTold(string $code, SignUpCodeRefused $refusal): void
    {
        $this->cognito->append(new CognitoIdentityProviderException('Refused', new Command('ConfirmSignUp'), ['code' => $code]));

        try {
            $this->signUps->confirm('01900000-0000-7000-8000-000000000395', '123456');
            $this->fail('The code was expected to be refused');
        } catch (SignUpCodeRefused $told) {
            $this->assertSame([$refusal->reason, $refusal->getMessage()], [$told->reason, $told->getMessage()]);
        }
    }

    public function testAnEmailAnotherUserConfirmedMeanwhileLeavesTheSignUpUnconfirmed(): void
    {
        $this->cognito->append(new CognitoIdentityProviderException('Taken', new Command('ConfirmSignUp'), ['code' => 'AliasExistsException']));

        $this->assertFalse($this->signUps->confirm('01900000-0000-7000-8000-000000000395', '123456'));
        $this->assertSame(0, $this->cognito->count(), 'Cognito was asked nothing more');
    }

    public function testAnyOtherFailureOfCognitoIsThrownAsItCame(): void
    {
        $failure = new CognitoIdentityProviderException('Invalid', new Command('ConfirmSignUp'), ['code' => 'InvalidParameterException']);
        $this->cognito->append($failure);

        $this->expectExceptionObject($failure);

        $this->signUps->confirm('01900000-0000-7000-8000-000000000395', '123456');
    }

    /**
     * The pool and its sign-up client, as the API caches them once found.
     */
    private function knownPool(): ArrayAdapter
    {
        $cache = new ArrayAdapter();
        foreach (['id' => 'eu-west-3_pool', 'client.'.UserPool::SIGN_UP_CLIENT_NAME => 'sign-up-client', 'sign-up-secret' => 'secret'] as $what => $value) {
            $cache->get(sprintf('user_pool.%s.%s', self::POOL, $what), static fn (): string => $value);
        }

        return $cache;
    }
}
