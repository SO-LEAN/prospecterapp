<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\Shared\Typed;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\DeliversThroughTheOutbox;

final class RegisterMemberCommandTest extends ApiTestCase
{
    use DeliversThroughTheOutbox;

    private const string FOUNDER = 'founder@babbage.test';
    private const string MEMBER = 'ada@babbage.test';
    private const string PASSWORD = 'analytical-engine';

    protected function setUp(): void
    {
        parent::setUp();
        $command = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:account:open'));
        $command->execute(['corporate-name' => 'Babbage & Co', 'email' => self::FOUNDER, '--password' => self::PASSWORD]);
    }

    protected function tearDown(): void
    {
        $this->deliverAsTheTestsDo();
        parent::tearDown();
    }

    public function testTheMemberSignsInToTheAccountOfTheAdministratorUnderAProfileOfTheirOwnWithTheirLoginEmail(): void
    {
        $this->assertSame(Command::SUCCESS, $this->register(self::FOUNDER, self::MEMBER));

        $this->signInAs(self::MEMBER);
        $account = $this->requestJson('GET', '/api/me');

        $this->assertResponseIsSuccessful();
        $this->assertSame('Babbage & Co', Typed::document(Typed::document($account['organization'])['legalIdentity'])['corporateName']);
        $this->assertSame(['firstName' => null, 'lastName' => null], $account['name'], 'the member fills in their profile');
        $this->assertSame(self::MEMBER, Typed::document($account['contactDetails'])['email']);
        $this->assertSame(self::MEMBER, $this->requestJson('GET', '/api/me/sign-in')['loginEmail']);
    }

    public function testTheGestureCommitsInAccountsAloneThroughTheOutbox(): void
    {
        $this->deliverThroughTheOutbox();
        $outboxOfThePersonalData = $this->outboxOf('personal_data');

        $this->assertSame(Command::SUCCESS, $this->register(self::FOUNDER, self::MEMBER));

        $this->assertSame($outboxOfThePersonalData, $this->outboxOf('personal_data'));
        $this->assertCount(1, $this->outboxOf('accounts'));
        $this->assertNotNull($this->credentials()->memberSigningInWith(self::MEMBER));
    }

    public function testTheNameIsNoLongerAnOption(): void
    {
        $this->expectException(InvalidOptionException::class);

        $this->register(self::FOUNDER, self::MEMBER, '--first-name=Ada');
    }

    public function testAProspectorRegisteredWithoutOptionsHasNoRightToPersonalData(): void
    {
        $this->register(self::FOUNDER, self::MEMBER);

        $this->signInAs(self::MEMBER);
        $this->requestJson('GET', '/api/organizations');
        $this->assertResponseIsSuccessful('the member prospects');
        $this->requestJson('GET', '/api/phone-numbers/0388000042');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testTheOptionGivesTheRightToPersonalData(): void
    {
        $this->register(self::FOUNDER, self::MEMBER, '--personal-data');

        $this->signInAs(self::MEMBER);
        $this->requestJson('GET', '/api/phone-numbers/0388000042');
        $this->assertResponseIsSuccessful();
    }

    public function testOnlyAnAdministratorRegistersAMember(): void
    {
        $this->assertSame(Command::FAILURE, $this->register('prospector@solean-it.io', self::MEMBER));
        $this->assertNull($this->credentials()->memberSigningInWith(self::MEMBER));
    }

    public function testAnEmailSomebodySignsInWithRegistersNobody(): void
    {
        $this->assertSame(Command::FAILURE, $this->register(self::FOUNDER, 'assistant@solean-it.io'));
    }

    public function testAnAdministratorNobodySignsInWithRegistersNobody(): void
    {
        $this->assertSame(Command::FAILURE, $this->register('nobody@babbage.test', self::MEMBER));
    }

    public function testAShortPasswordRegistersNobody(): void
    {
        $this->assertSame(Command::INVALID, $this->register(self::FOUNDER, self::MEMBER, '--password=short'));
        $this->assertNull($this->credentials()->memberSigningInWith(self::MEMBER));
    }

    private function register(string $administratorEmail, string $email, string ...$options): int
    {
        $command = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:member:register'));
        $input = ['administrator-email' => $administratorEmail, 'email' => $email, '--password' => self::PASSWORD];

        foreach ($options as $option) {
            [$name, $value] = explode('=', $option, 2) + [1 => true];
            $input[$name] = $value;
        }

        return $command->execute($input);
    }

    private function signInAs(string $email): void
    {
        $pool = self::service(UserPool::class);
        $tokens = Typed::document(self::service(CognitoIdentityProviderClient::class)->adminInitiateAuth([
            'UserPoolId' => $pool->id(),
            'ClientId' => $pool->clientId(),
            'AuthFlow' => 'ADMIN_USER_PASSWORD_AUTH',
            'AuthParameters' => ['USERNAME' => Typed::string($this->credentials()->memberSigningInWith($email)), 'PASSWORD' => self::PASSWORD],
        ])['AuthenticationResult']);

        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.Typed::string($tokens['AccessToken']));
    }

    private function credentials(): Credentials
    {
        return self::service(Credentials::class);
    }
}
