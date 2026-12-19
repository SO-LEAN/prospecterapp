<?php

declare(strict_types=1);

namespace Tests\App\SignIn;

use App\Demo\DemoData;
use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Repository\MemberRepository;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * `app:profiles:give-login-emails` gives every member's profile the email the member signs in with: the members
 * registered before their profile started with it, and those whose profile held another email.
 */
class GiveProfilesTheirLoginEmailsCommandTest extends ApiTestCase
{
    use ReadsResources;

    private CommandTester $command;

    public function testAProfileWithoutAnEmailReceivesTheLoginEmail(): void
    {
        $camille = $this->aMemberOfTheFixtures('camille', Role::User, Role::Prospector);

        $this->assertSame(Command::SUCCESS, $this->giveLoginEmails());

        $this->login($camille);
        $this->assertSame($this->memberIdOf($camille).'@solean-it.io', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    public function testAProfileWithAnotherEmailTakesTheLoginEmail(): void
    {
        $this->aProfileWithTheEmail(DemoData::PROSPECTOR, 'camille.martin@exemple.fr');

        $this->giveLoginEmails();

        $this->login();
        $this->assertSame('prospector@solean-it.io', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    public function testAMemberWhoseProfileCannotReceiveTheEmailIsReportedAndTheOthersReceiveIt(): void
    {
        $withoutProfile = $this->aMemberWithoutProfile();
        $camille = $this->aMemberOfTheFixtures('camille', Role::User, Role::Prospector);

        $this->assertSame(Command::FAILURE, $this->giveLoginEmails());

        $this->assertStringContainsString($withoutProfile, $this->command->getDisplay());
        $this->login($camille);
        $this->assertSame($this->memberIdOf($camille).'@solean-it.io', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    /**
     * A profile given another email than the login email, as members could give it before they had only one.
     */
    private function aProfileWithTheEmail(string $member, string $email): void
    {
        $persons = self::service(PersonRepository::class);
        $person = $persons->get(new PersonId(self::service(MyAccountRetriever::class)->of(new MemberId($member))->personId));
        $person->receiveTheLoginEmail(new Email($email), new MemberId($member), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $persons->save($person);
    }

    private function aMemberWithoutProfile(): string
    {
        $member = Member::register(new MemberId(self::newIdentity()), $this->accountOfTheFixtures(), new ProfileId(self::newIdentity()), Role::User, Role::Prospector);
        self::service(MemberRepository::class)->save($member);

        return $member->id()->value;
    }

    private function giveLoginEmails(): int
    {
        $this->command = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:profiles:give-login-emails'));

        return $this->command->execute([]);
    }
}
