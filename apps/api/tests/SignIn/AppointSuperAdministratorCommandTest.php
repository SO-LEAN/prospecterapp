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

        $this->assertSame(Command::SUCCESS, $this->appoint($memberId.'@solean-it.io'));

        $this->assertSame([UserPool::SUPER_ADMINISTRATORS], $this->groupsOf($memberId));
    }

    public function testNobodyIsAppointedUnderAnEmailNobodySignsInWith(): void
    {
        $this->assertSame(Command::FAILURE, $this->appoint('nobody@solean-it.io'));
    }

    private function appoint(string $email): int
    {
        return new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:super-administrator:appoint'))->execute(['email' => $email]);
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
