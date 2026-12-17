<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\SignIn\CognitoLoginEmails;
use App\SignIn\Credentials;
use App\SignIn\OAuth\AuthorizationServer;
use App\SignIn\OAuth\ProtectedResource;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\CognitoIdentityProvider\Exception\CognitoIdentityProviderException;
use Aws\Command;
use Aws\MockHandler;
use Prospecter\Core\PersonalData\Domain\Port\LoginEmails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Tests\App\Base\ApiTestCase;

/**
 * PersonalData asks Cognito for the email a member signs in with, to start their profile with it.
 */
final class CognitoLoginEmailsTest extends ApiTestCase
{
    public function testAMemberSignsInWithTheEmailTheirCredentialsHold(): void
    {
        $member = self::newIdentity();
        self::service(Credentials::class)->register($member, 'camille@exemple.fr', 'analytical-engine');

        $this->assertEquals(new Email('camille@exemple.fr'), self::service(LoginEmails::class)->of(new MemberId($member)));
    }

    public function testAMemberWithoutCredentialsYetHasNoLoginEmail(): void
    {
        $this->assertNull(self::service(LoginEmails::class)->of(new MemberId(self::newIdentity())));
    }

    public function testAnyOtherFailureOfCognitoReachesTheCaller(): void
    {
        $failure = new CognitoIdentityProviderException('Unavailable', new Command('AdminGetUser'), ['code' => 'InternalErrorException']);

        $this->expectExceptionObject($failure);

        $this->loginEmailsAnswering($failure)->of(new MemberId(self::newIdentity()));
    }

    private function loginEmailsAnswering(CognitoIdentityProviderException $failure): CognitoLoginEmails
    {
        $cognito = new CognitoIdentityProviderClient(['region' => 'eu-west-3', 'credentials' => ['key' => 'test', 'secret' => 'test'], 'handler' => new MockHandler([$failure])]);
        $knownPool = new ArrayAdapter();
        $knownPool->get('user_pool.prospecter-test.id', static fn (): string => 'eu-west-3_pool');
        $pool = new UserPool($cognito, $knownPool, 'prospecter-test', 'eu-west-3', 'https://keys.test/%s', new AuthorizationServer(new ProtectedResource('api.test')));

        return new CognitoLoginEmails(new Credentials($cognito, $pool));
    }
}
