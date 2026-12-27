<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * An administrator changes a member's roles from « Réglages › Équipe ».
 */
#[Group('api')]
class TeamRolesChangeApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAnAdministratorChangesAMembersRolesAndGetsTheirTeamBack(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $team = $this->requestJson('PATCH', sprintf('/api/me/team/members/%s/roles', $this->memberIdOf('assistant-user')), ['roles' => ['prospector', 'personalData']]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['prospector', 'personalData'], self::valueAt($team, 'members', 1, 'roles'));
        $this->assertSame(['prospector', 'personalData'], self::valueAt($this->requestJson('GET', '/api/me/team'), 'members', 1, 'roles'));
    }

    public function testAnAdministratorsTeamOffersToChangeEachMembersRoles(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame(['href' => sprintf('/api/me/team/members/%s/roles', $this->memberIdOf('assistant-user')), 'method' => 'PATCH'], self::valueAt($team, 'members', 1, '_links', 'changeRoles'));
        $this->assertSame(['href' => sprintf('/api/me/team/members/%s/roles', $this->memberIdOf('administrator')), 'method' => 'PATCH'], self::valueAt($team, 'members', 4, '_links', 'changeRoles'));
    }

    public function testTheTeamOfAProspectorWithPersonalDataOffersNoRoleChange(): void
    {
        $this->login();

        $this->assertSame([[], [], [], []], $this->eachMembersLinks());
    }

    public function testTheTeamOfAProspectorWithoutPersonalDataOffersNoRoleChange(): void
    {
        $this->login('assistant-user');

        $this->assertSame([[], [], [], []], $this->eachMembersLinks());
    }

    public function testARoleTheApiDoesNotNameIsRefusedOnItsField(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('PATCH', sprintf('/api/me/team/members/%s/roles', $this->memberIdOf('assistant-user')), ['roles' => ['prospector', 'boss']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['propertyPath' => 'roles[1]', 'title' => 'The value you selected is not a valid choice.'], ['propertyPath' => self::valueAt($problem, 'violations', 0, 'propertyPath'), 'title' => self::valueAt($problem, 'violations', 0, 'title')]);
    }

    /**
     * @return list<mixed>
     */
    private function eachMembersLinks(): array
    {
        $team = $this->requestJson('GET', '/api/me/team');

        return array_map(static fn (array $member): mixed => $member['_links'], Typed::documents($team['members']));
    }
}
