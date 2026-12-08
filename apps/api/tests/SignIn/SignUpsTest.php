<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\EmailTakenMeanwhile;
use App\SignIn\OAuth\AuthorizationServer;
use App\SignIn\OAuth\ProtectedResource;
use App\SignIn\SignUpCodeRefused;
use App\SignIn\SignUps;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Aws\Command;
use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * How the API confirms a sign-up's code on Cognito. MiniStack's pool checks no code, so Cognito's answers are scripted,
 * by the operation asked.
 */
class SignUpsTest extends TestCase
{
    private const string POOL = 'prospecter-test';
    private const string THE_SIGN_UP = '01900000-0000-7000-8000-000000000395';
    private const string THE_EMAIL = 'julie@exemple.fr';
    private const int MOST_CALLS_OF_A_CONFIRMATION = 8;

    /** @var array<string, Result|CognitoIdentityProviderException> */
    private array $answers = [];

    /** @var list<string> */
    private array $asked = [];

    private SignUps $signUps;

    protected function setUp(): void
    {
        $cognito = new MockHandler();
        for ($call = 0; $call < self::MOST_CALLS_OF_A_CONFIRMATION; ++$call) {
            $cognito->append($this->answer(...));
        }
        $client = new CognitoIdentityProviderClient(['region' => 'eu-west-3', 'credentials' => ['key' => 'test', 'secret' => 'test'], 'handler' => $cognito]);
        $this->signUps = new SignUps($client, new UserPool($client, $this->knownPool(), self::POOL, 'eu-west-3', 'https://keys.test/%s', new AuthorizationServer(new ProtectedResource('api.test'))));
        $this->answers = [
            'AdminGetUser' => new Result(['UserAttributes' => [['Name' => 'email', 'Value' => self::THE_EMAIL]]]),
            'ListUsers' => new Result(['Users' => [['Username' => self::THE_SIGN_UP, 'UserStatus' => 'CONFIRMED']]]),
        ];
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function refusals(): iterable
    {
        yield 'a wrong code' => ['CodeMismatchException', 'codeMismatch', 'This code is not the one sent'];
        yield 'an expired code' => ['ExpiredCodeException', 'codeExpired', 'This code expired'];
    }

    #[DataProvider('refusals')]
    public function testCognitosRefusalOfTheCodeIsTold(string $cognitosRefusal, string $reason, string $message): void
    {
        $this->answers['ConfirmSignUp'] = $this->refusal($cognitosRefusal);

        $this->assertSame([$reason, $message], $this->refusalOfTheCode());
        $this->assertNotContains('AdminDisableUser', $this->asked);
    }

    public function testASignUpCognitoDoesNotKnowIsToldAsAWrongCode(): void
    {
        $this->answers['AdminGetUser'] = $this->refusal('UserNotFoundException');

        $this->assertSame(['codeMismatch', 'This code is not the one sent'], $this->refusalOfTheCode());
        $this->assertNotContains('ConfirmSignUp', $this->asked);
    }

    public function testAWrongCodeIsToldAsSuchEvenForAnEmailAnotherUserConfirmed(): void
    {
        $this->answers['ListUsers'] = new Result(['Users' => [['Username' => 'another user', 'UserStatus' => 'CONFIRMED']]]);
        $this->answers['ConfirmSignUp'] = $this->refusal('CodeMismatchException');

        $this->assertSame(['codeMismatch', 'This code is not the one sent'], $this->refusalOfTheCode());
    }

    public function testTheCodeAcceptedVerifiesTheEmailAndKeepsThePersonFromSigningIn(): void
    {
        $this->signUps->confirm(self::THE_SIGN_UP, '123456');

        $this->assertSame(['AdminGetUser', 'ConfirmSignUp', 'AdminDisableUser', 'ListUsers', 'AdminUpdateUserAttributes'], $this->asked);
    }

    public function testAnEmailCognitoGaveAnotherUserMeanwhileLeavesTheSignUpUnconfirmed(): void
    {
        $this->answers['ConfirmSignUp'] = $this->refusal('AliasExistsException');

        $this->expectException(EmailTakenMeanwhile::class);

        try {
            $this->signUps->confirm(self::THE_SIGN_UP, '123456');
        } finally {
            $this->assertSame(['AdminGetUser', 'ConfirmSignUp'], $this->asked);
        }
    }

    public function testAnEmailAnotherUserConfirmedMeanwhileIsToldOnceThePersonCannotSignIn(): void
    {
        $this->answers['ListUsers'] = new Result(['Users' => [
            ['Username' => self::THE_SIGN_UP, 'UserStatus' => 'CONFIRMED'],
            ['Username' => 'another user', 'UserStatus' => 'CONFIRMED'],
        ]]);

        $this->expectException(EmailTakenMeanwhile::class);

        try {
            $this->signUps->confirm(self::THE_SIGN_UP, '123456');
        } finally {
            $this->assertContains('AdminDisableUser', $this->asked);
            $this->assertNotContains('AdminUpdateUserAttributes', $this->asked, 'Two users would sign in with the same verified email');
        }
    }

    public function testAnyOtherFailureOfCognitoIsThrownAsItCame(): void
    {
        $this->answers['ConfirmSignUp'] = $this->refusal('InvalidParameterException');

        $this->expectExceptionObject($this->answers['ConfirmSignUp']);

        $this->signUps->confirm(self::THE_SIGN_UP, '123456');
    }

    private function answer(CommandInterface $command): Result|CognitoIdentityProviderException
    {
        $this->asked[] = $command->getName();

        return $this->answers[$command->getName()] ?? new Result([]);
    }

    private function refusal(string $code): CognitoIdentityProviderException
    {
        return new CognitoIdentityProviderException('Refused', new Command('Any'), ['code' => $code]);
    }

    /**
     * @return array{string, string}
     */
    private function refusalOfTheCode(): array
    {
        try {
            $this->signUps->confirm(self::THE_SIGN_UP, '123456');
        } catch (SignUpCodeRefused $refusal) {
            return [$refusal->reason, $refusal->getMessage()];
        }
        $this->fail('The code was expected to be refused');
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
