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

    public function testTheTeamOfAMemberWhoIsNoAdministratorOffersNoRoleChange(): void
    {
        $this->login();

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame([[], [], [], []], array_map(static fn (array $member): mixed => $member['_links'], Typed::documents($team['members'])));
    }

    public function testARoleTheApiDoesNotNameIsRefusedOnItsField(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('PATCH', sprintf('/api/me/team/members/%s/roles', $this->memberIdOf('assistant-user')), ['roles' => ['prospector', 'boss']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('roles[1]', self::valueAt($problem, 'violations', 0, 'propertyPath'));
    }
}
