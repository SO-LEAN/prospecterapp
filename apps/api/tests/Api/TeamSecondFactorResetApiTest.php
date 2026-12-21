<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\SignIn\Credentials;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * An administrator resets, from « Réglages › Équipe », the second factor a member lost. The member signs in with their
 * password alone, then adds a new one.
 */
#[Group('api')]
class TeamSecondFactorResetApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAnAdministratorResetsTheSecondFactorAMemberLost(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $member = $this->memberIdOf($this->aMemberOfTheFixtures('member', Role::User, Role::Prospector));
        $this->anAuthenticatorAppIsOnFor($member);

        $team = $this->requestJson('DELETE', sprintf('/api/me/team/members/%s/second-factor', $member));

        $this->assertResponseIsSuccessful();
        $this->assertContains($member, array_column(self::recordsAt($team, 'members'), 'id'));
        $this->assertFalse(self::service(Credentials::class)->authenticatorAppIsOn($member));
    }

    public function testAMemberWhoNeverTurnedASecondFactorOnHasNoneToReset(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $member = $this->memberIdOf($this->aMemberOfTheFixtures('member', Role::User, Role::Prospector));

        $problem = $this->requestJson('DELETE', sprintf('/api/me/team/members/%s/second-factor', $member));

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame('noSecondFactorToReset', $problem['reason']);
        $this->assertSame('The member has no second factor to reset', $problem['detail']);
        $this->assertSame(['member' => $member], self::valueAt($problem, 'violations', 0, 'context'));
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('everyMemberButAnAdministrator')]
    public function testOnlyAnAdministratorResetsASecondFactor(string $reference, array $roles): void
    {
        $member = $this->memberIdOf($this->aMemberOfTheFixtures('member', Role::User, Role::Prospector));
        $this->anAuthenticatorAppIsOnFor($member);
        $this->login($this->aMemberOfTheFixtures($reference, ...$roles));

        $problem = $this->requestJson('DELETE', sprintf('/api/me/team/members/%s/second-factor', $member));

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('administratorsOnly', $problem['reason']);
        $this->assertSame('Only the account\'s administrators can reset a member\'s second factor', $problem['detail']);
        $this->assertTrue(self::service(Credentials::class)->authenticatorAppIsOn($member));
    }

    /**
     * @return iterable<string, array{string, list<Role>}>
     */
    public static function everyMemberButAnAdministrator(): iterable
    {
        yield 'a prospector managing the personal data' => ['prospector-with-the-right', [Role::User, Role::Prospector, Role::PersonalData]];
        yield 'a prospector without the right to manage personal data' => ['prospector-without-the-right', [Role::User, Role::Prospector]];
        yield 'a member who does not prospect' => ['member-who-does-not-prospect', [Role::User]];
    }

    public function testTheSecondFactorOfAMemberOfAnotherAccountIsUnknown(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->anAuthenticatorAppIsOnFor($member);
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('DELETE', sprintf('/api/me/team/members/%s/second-factor', $member));

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownMember', $problem['reason']);
        $this->assertTrue(self::service(Credentials::class)->authenticatorAppIsOn($member));
    }

    public function testAnAdministratorsTeamOffersToResetTheSecondFactorOfTheOtherMembersWhoTurnedItOn(): void
    {
        $administrator = $this->memberIdOf($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $withTheApp = $this->memberIdOf($this->aMemberOfTheFixtures('member', Role::User, Role::Prospector));
        $this->anAuthenticatorAppIsOnFor($withTheApp);
        $this->login('administrator');
        $this->anAuthenticatorAppIsOnFor($administrator);

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame([$withTheApp => sprintf('/api/me/team/members/%s/second-factor', $withTheApp)], self::resetLinksIn($team));
    }

    public function testTheTeamNoLongerOffersToResetASecondFactorOnceItIsReset(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $member = $this->memberIdOf($this->aMemberOfTheFixtures('member', Role::User, Role::Prospector));
        $this->anAuthenticatorAppIsOnFor($member);

        $team = $this->requestJson('DELETE', sprintf('/api/me/team/members/%s/second-factor', $member));

        $this->assertSame([], self::resetLinksIn($team));
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('everyMemberButAnAdministrator')]
    public function testAMemberWhoIsNoAdministratorIsOfferedNoReset(string $reference, array $roles): void
    {
        $this->anAuthenticatorAppIsOnFor($this->memberIdOf($this->aMemberOfTheFixtures('member', Role::User, Role::Prospector)));
        $this->login($this->aMemberOfTheFixtures($reference, ...$roles));

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame([], self::resetLinksIn($team));
    }

    /**
     * @param array<string, mixed> $team
     *
     * @return array<string, string> the reset links' addresses, by member id
     */
    private static function resetLinksIn(array $team): array
    {
        $links = [];

        foreach (self::recordsAt($team, 'members') as $teammate) {
            if (array_key_exists('resetSecondFactor', self::recordAt($teammate, '_links'))) {
                $links[self::stringAt($teammate, 'id')] = self::stringAt($teammate, '_links', 'resetSecondFactor', 'href');
            }
        }

        return $links;
    }

    private function anAuthenticatorAppIsOnFor(string $member): void
    {
        self::service(CognitoIdentityProviderClient::class)->adminSetUserMFAPreference([
            'UserPoolId' => self::service(UserPool::class)->id(),
            'Username' => $member,
            'SoftwareTokenMfaSettings' => ['Enabled' => true, 'PreferredMfa' => true],
        ]);
    }
}
