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

    public function testTheTeamOfAMemberWithoutTheRightToManagePersonalDataOffersNoInvitation(): void
    {
        $this->login('assistant-user');

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame(['self'], array_keys(Typed::array($team['_links'])));
    }

    public function testAnAdministratorInvitesAMemberWhoJoinsTheirTeamWithTheRolesGivenAndTheirLoginEmailInTheirProfile(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $team = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => ['prospector']]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(['name' => ['firstName' => null, 'lastName' => null], 'email' => 'camille@exemple.fr', 'picture' => null, 'roles' => ['prospector']], array_diff_key(Typed::document(self::valueAt($team, 'members', 5)), ['_links' => true]));
        $credentials = self::service(Credentials::class);
        $this->assertSame('camille@exemple.fr', $credentials->loginEmailOf((string) $credentials->memberSigningInWith('camille@exemple.fr')));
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

    public function testARemovedMemberInvitedAgainWithTheirEmailComesBackWithTheRolesGiven(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $leaving = $this->memberIdOf($this->aMemberOfTheFixtures('leaving', Role::User, Role::Prospector));
        $this->requestJson('DELETE', sprintf('/api/me/team/members/%s', $leaving));

        $team = $this->requestJson('POST', '/api/me/team/members', ['email' => $leaving.'@solean-it.io', 'roles' => ['prospector', 'personalData']]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(['prospector', 'personalData'], array_combine($this->idsIn($team), array_column(Typed::documents($team['members']), 'roles'))[$leaving] ?? null);
        $this->assertSame($leaving, self::service(Credentials::class)->memberSigningInWith($leaving.'@solean-it.io'));
        $this->assertSame([true, 'RESET_REQUIRED'], [$this->userOf($leaving)['Enabled'], $this->userOf($leaving)['UserStatus']]);
    }

    public function testARefusedInvitationLeavesTheUserOfTheMemberWhoSignsInWithTheEmail(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $this->requestJson('POST', '/api/me/team/members', ['email' => 'assistant@solean-it.io', 'roles' => ['prospector']]);

        $this->assertSame($this->memberIdOf('assistant-user'), self::service(Credentials::class)->memberSigningInWith('assistant@solean-it.io'));
        $this->assertSame([true, 'CONFIRMED'], [$this->userOf($this->memberIdOf('assistant-user'))['Enabled'], $this->userOf($this->memberIdOf('assistant-user'))['UserStatus']]);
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

    public function testAMemberWithoutTheRightToManagePersonalDataCannotInviteAndNobodyJoins(): void
    {
        $this->login('assistant-user');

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
        $this->assertSame([['propertyPath' => 'email', 'title' => 'This value is not a valid email address.']], $this->violationsOf($problem));
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('camille'));
    }

    public function testAnEmptyEmailIsRefusedOnItsFieldAndNobodyJoins(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => '', 'roles' => ['prospector']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([['propertyPath' => 'email', 'title' => 'This value should not be blank.']], $this->violationsOf($problem));
        $this->assertCount(5, Typed::array(self::valueAt($this->requestJson('GET', '/api/me/team'), 'members')));
    }

    public function testAnEmailLongerThan255CharactersIsRefusedOnItsFieldAndNobodyJoins(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $email = str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 60).'.fr';

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => $email, 'roles' => ['prospector']]);

        $this->assertSame(256, strlen($email));
        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([['propertyPath' => 'email', 'title' => 'This value is too long. It should have 255 characters or less.']], $this->violationsOf($problem));
        $this->assertCount(5, Typed::array(self::valueAt($this->requestJson('GET', '/api/me/team'), 'members')));
    }

    public function testARoleTheApiDoesNotNameIsRefusedOnItsField(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('POST', '/api/me/team/members', ['email' => 'camille@exemple.fr', 'roles' => ['prospector', 'ROLE_ADMIN']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([['propertyPath' => 'roles[1]', 'title' => 'The value you selected is not a valid choice.']], $this->violationsOf($problem));
        $this->assertNull(self::service(Credentials::class)->memberSigningInWith('camille@exemple.fr'));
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

    /**
     * @param array<string, mixed> $problem
     *
     * @return list<array{propertyPath: string, title: string}>
     */
    private function violationsOf(array $problem): array
    {
        return array_map(static fn (array $violation): array => ['propertyPath' => Typed::string($violation['propertyPath']), 'title' => Typed::string($violation['title'])], Typed::documents($problem['violations'] ?? []));
    }

    /**
     * The members' ids, as each one's link to change their roles names them.
     *
     * @param array<string, mixed> $team
     *
     * @return list<string>
     */
    private function idsIn(array $team): array
    {
        return array_map(static fn (array $member): string => basename(dirname(Typed::string(self::valueAt($member, '_links', 'changeRoles', 'href')))), Typed::documents($team['members']));
    }

    /**
     * @return array<string, mixed>
     */
    private function userOf(string $memberId): array
    {
        return Typed::document(self::service(CognitoIdentityProviderClient::class)->adminGetUser(['UserPoolId' => self::service(UserPool::class)->id(), 'Username' => $memberId])->toArray());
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
