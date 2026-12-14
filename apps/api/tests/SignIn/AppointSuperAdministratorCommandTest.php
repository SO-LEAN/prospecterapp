<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\Shared\Typed;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;

/**
 * The super administrator is a member of the user pool's group `super_administrators` (ADR 0262). Nobody joins it from
 * the API: a command appoints them by their login email.
 */
final class AppointSuperAdministratorCommandTest extends ApiTestCase
{
    public function testAMemberAppointedByTheirLoginEmailJoinsTheSuperAdministrators(): void
    {
        $memberId = $this->memberIdOf($this->aMemberOfTheFixtures('appointed', Role::User));

        $command = $this->appoint($memberId.'@solean-it.io');

        $this->assertSame(Command::SUCCESS, $command->getStatusCode());
        $this->assertStringContainsString('"'.$memberId.'@solean-it.io" is a super administrator.', self::sentenceOf($command));
        $this->assertSame([UserPool::SUPER_ADMINISTRATORS], $this->groupsOf($memberId));
    }

    public function testNobodyIsAppointedUnderAnEmailNobodySignsInWith(): void
    {
        $before = $this->superAdministrators();

        $command = $this->appoint('nobody@solean-it.io');

        $this->assertSame(Command::FAILURE, $command->getStatusCode());
        $this->assertStringContainsString('Nobody signs in with "nobody@solean-it.io".', self::sentenceOf($command));
        $this->assertSame($before, $this->superAdministrators());
    }

    private function appoint(string $email): CommandTester
    {
        $command = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:super-administrator:appoint'));
        $command->execute(['email' => $email]);

        return $command;
    }

    /** What the command said, on one line, as the console wraps it. */
    private static function sentenceOf(CommandTester $command): string
    {
        return preg_replace('/\s+/', ' ', $command->getDisplay()) ?? '';
    }

    /**
     * @return list<string>
     */
    private function superAdministrators(): array
    {
        $users = self::service(CognitoIdentityProviderClient::class)->listUsersInGroup(['UserPoolId' => self::service(UserPool::class)->id(), 'GroupName' => UserPool::SUPER_ADMINISTRATORS])['Users'] ?? [];

        return Typed::strings(array_column(Typed::documents($users), 'Username'));
    }

    /**
     * @return list<string>
     */
    private function groupsOf(string $memberId): array
    {
        $groups = self::service(CognitoIdentityProviderClient::class)->adminListGroupsForUser(['UserPoolId' => self::service(UserPool::class)->id(), 'Username' => $memberId])['Groups'] ?? [];

        return Typed::strings(array_column(Typed::documents($groups), 'GroupName'));
    }
}
