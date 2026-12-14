<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * My team: the members of my account, named by their profiles as I may read them, with their roles.
 */
#[Group('api')]
class MyTeamApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAMemberSeesTheMembersOfTheirAccountWithTheirNamesEmailsAndRoles(): void
    {
        $this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin);
        $this->login();

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            ['name' => ['firstName' => 'Camille', 'lastName' => 'Martin'], 'email' => 'prospector@solean-it.io', 'picture' => null, 'roles' => ['prospector', 'personalData']],
            ['name' => ['firstName' => 'Louis', 'lastName' => 'Petit'], 'email' => 'assistant@solean-it.io', 'picture' => null, 'roles' => ['prospector']],
            ['name' => ['firstName' => null, 'lastName' => null], 'email' => null, 'picture' => null, 'roles' => ['prospector']],
            ['name' => ['firstName' => 'Claire', 'lastName' => 'Rousseau'], 'email' => 'super-administrator@solean-it.io', 'picture' => null, 'roles' => ['prospector']],
            ['name' => ['firstName' => null, 'lastName' => null], 'email' => null, 'picture' => null, 'roles' => ['administrator']],
        ], $team['members']);
        $this->assertSame(['href' => '/api/me/team', 'method' => 'GET'], self::valueAt($team, '_links', 'self'));
    }

    public function testAMemberWithoutTheRightToManagePersonalDataStillReadsTheNamesAndEmailsOfTheirColleagues(): void
    {
        $this->login('assistant-user');

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            ['name' => ['firstName' => 'Camille', 'lastName' => 'Martin'], 'email' => 'prospector@solean-it.io', 'picture' => null, 'roles' => ['prospector', 'personalData']],
            ['name' => ['firstName' => 'Louis', 'lastName' => 'Petit'], 'email' => 'assistant@solean-it.io', 'picture' => null, 'roles' => ['prospector']],
            ['name' => ['firstName' => null, 'lastName' => null], 'email' => null, 'picture' => null, 'roles' => ['prospector']],
            ['name' => ['firstName' => 'Claire', 'lastName' => 'Rousseau'], 'email' => 'super-administrator@solean-it.io', 'picture' => null, 'roles' => ['prospector']],
        ], $team['members']);
    }

    public function testOnlyAMemberWithTheRightToManagePersonalDataSeesTheirColleaguesPictures(): void
    {
        $this->login();
        $picture = self::valueAt($this->uploadImage('/api/me/picture'), 'picture');

        $this->login($this->aMemberOfTheFixtures('another manager of personal data', Role::User, Role::Prospector, Role::PersonalData));
        $this->assertSame($picture, self::valueAt($this->requestJson('GET', '/api/me/team'), 'members', 0, 'picture'));

        $this->login('assistant-user');
        $colleague = self::valueAt($this->requestJson('GET', '/api/me/team'), 'members', 0);

        $this->assertSame(['name' => ['firstName' => 'Camille', 'lastName' => 'Martin'], 'email' => 'prospector@solean-it.io', 'picture' => null, 'roles' => ['prospector', 'personalData']], $colleague);
    }
}
