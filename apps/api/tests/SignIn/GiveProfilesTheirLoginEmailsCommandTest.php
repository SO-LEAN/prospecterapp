<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * `app:profiles:give-login-emails` gives every member's profile without an email the email the member signs in with:
 * the members registered before their profile started with it.
 */
class GiveProfilesTheirLoginEmailsCommandTest extends ApiTestCase
{
    use ReadsResources;

    public function testAProfileWithoutAnEmailReceivesTheLoginEmail(): void
    {
        $camille = $this->aMemberOfTheFixtures('camille', Role::User, Role::Prospector);

        $this->assertSame(Command::SUCCESS, $this->giveLoginEmails());

        $this->login($camille);
        $this->assertSame($this->memberIdOf($camille).'@solean-it.io', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    public function testAProfileWithAnEmailKeepsIt(): void
    {
        $this->login();
        $this->requestJson('PATCH', '/api/me/contact-details', ['email' => 'camille.martin@exemple.fr', 'phoneNumber' => null, 'language' => null]);

        $this->giveLoginEmails();

        $this->assertSame('camille.martin@exemple.fr', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    private function giveLoginEmails(): int
    {
        return new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:profiles:give-login-emails'))->execute([]);
    }
}
