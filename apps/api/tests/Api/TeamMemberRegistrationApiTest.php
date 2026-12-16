<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * An administrator invites a member from « Réglages › Équipe »: the member joins the account and signs in with the
 * email the administrator gives, once they have chosen their password (ADR 0075).
 */
#[Group('api')]
class TeamMemberRegistrationApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAnAdministratorsTeamOffersToInviteAMember(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame(['href' => '/api/me/team/members', 'method' => 'POST'], self::valueAt($team, '_links', 'registerMember'));
    }

    public function testTheTeamOfAMemberWhoIsNoAdministratorOffersNoInvitation(): void
    {
        $this->login();

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame(['self'], array_keys(Typed::array($team['_links'])));
    }

    public function testAnAdministratorInvitesAMemberWhoJoinsTheirTeamWithTheRolesGiven(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $team = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => ['prospector']]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(['name' => ['firstName' => null, 'lastName' => null], 'email' => null, 'picture' => null, 'roles' => ['prospector']], self::valueAt($team, 'members', 5));
        $this->assertNotNull(self::service(Credentials::class)->memberSigningInWith('camille@exemple.fr'));
    }

    public function testAnAdministratorGivesTheRightToManagePersonalDataAndToAdministerTheAccount(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $team = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => ['prospector', 'personalData', 'administrator']]);

        $this->assertSame(['prospector', 'personalData', 'administrator'], self::valueAt($team, 'members', 5, 'roles'));
    }

    public function testTheInvitedMemberIsEmailedACodeToChooseTheirPasswordAsForAForgottenOne(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => ['prospector']]);

        $this->assertSame('RESET_REQUIRED', $this->statusOfTheUserSigningInWith('camille@exemple.fr'));
    }

    public function testAnEmailThatAMemberAlreadySignsInWithIsRefusedAndNobodyJoins(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => 'assistant@solean-it.io', 'roles' => ['prospector']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('loginEmailTaken', $problem['reason']);
        $this->assertSame(['email'], $this->violatedFields($problem));
        $this->assertCount(5, Typed::array(self::valueAt($this->requestJson('GET', '/api/me/team'), 'members')));
    }

    public function testAMemberWhoIsNoAdministratorCannotInviteAndNobodyJoins(): void
    {
        $this->login();

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => ['prospector']]);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('administratorsOnly', $problem['reason']);
        $this->assertSame('Only the account\'s administrators can register a member', $problem['detail']);
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('camille@exemple.fr'));
    }

    public function testAnInvalidEmailIsRefusedOnItsField(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille', 'roles' => ['prospector']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['email'], $this->violatedFields($problem));
    }

    public function testARoleTheApiDoesNotNameIsRefusedOnItsField(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => ['prospector', 'ROLE_ADMIN']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['roles[1]'], $this->violatedFields($problem));
    }

    public function testAMemberWithoutARoleIsRefusedAndNobodyJoins(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => []]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('memberWithoutRole', $problem['reason']);
        $this->assertSame('A member needs at least one role: prospector, personal data or administrator', $problem['detail']);
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('camille@exemple.fr'));
    }

    private function statusOfTheUserSigningInWith(string $loginEmail): string
    {
        $user = self::service(CognitoIdentityProviderClient::class)->adminGetUser([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'Username' => (string) self::service(Credentials::class)->memberSigningInWith($loginEmail),
        ]);

        return Typed::string($user['UserStatus']);
    }
}
