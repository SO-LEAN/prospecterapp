<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use App\SignIn\UserPool;
use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * An administrator removes a member from « Réglages › Équipe », after reading what the member still has in progress.
 * The member no longer signs in (ADR 0075).
 */
#[Group('api')]
class TeamRemovalApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAnAdministratorRemovesAMemberWhoLeavesTheirTeam(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $leaving = $this->memberIdOf($this->aMemberOfTheFixtures('leaving', Role::User, Role::Prospector));

        $team = $this->requestJson('DELETE', sprintf('/api/me/team/members/%s', $leaving));

        $this->assertResponseIsSuccessful();
        $this->assertNotContains($leaving, $this->idsIn($team));
        $this->assertNotContains($leaving, $this->idsIn($this->requestJson('GET', '/api/me/team')));
    }

    public function testARemovedMemberNoLongerSignsInEvenWithATokenStillValid(): void
    {
        $leaving = $this->memberIdOf($this->aMemberOfTheFixtures('leaving', Role::User, Role::Prospector));
        $token = $this->tokensOf($leaving)['AccessToken'];
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $this->requestJson('DELETE', sprintf('/api/me/team/members/%s', $leaving));

        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$token);
        $this->requestJson('GET', '/api/me');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testARemovedMemberSignsInToReadThatTheirAccessWasRemoved(): void
    {
        $leaving = $this->memberIdOf($this->aMemberOfTheFixtures('leaving', Role::User, Role::Prospector));
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $this->requestJson('DELETE', sprintf('/api/me/team/members/%s', $leaving));

        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$this->tokensOf($leaving)['AccessToken']);
        $problem = $this->requestJson('GET', '/api/me');

        $this->assertResponseStatusCodeSame(401);
        $this->assertSame(['Unauthorized', 'The member was removed from the account.', 'memberRemoved'], [$problem['title'], $problem['detail'], $problem['reason']]);
    }

    public function testARemovedMembersUserStaysEnabledSoThatTheyLearnWhyAtSignIn(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $leaving = $this->memberIdOf($this->aMemberOfTheFixtures('leaving', Role::User, Role::Prospector));

        $this->requestJson('DELETE', sprintf('/api/me/team/members/%s', $leaving));

        $this->assertTrue($this->userOf($leaving)['Enabled']);
    }

    public function testAnAdministratorsTeamOffersToRemoveEachMemberButThemselves(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $team = $this->requestJson('GET', '/api/me/team');

        $this->assertSame(['href' => sprintf('/api/me/team/members/%s', $this->memberIdOf('assistant-user')), 'method' => 'DELETE'], self::valueAt($team, 'members', 1, '_links', 'remove'));
        $this->assertSame(['href' => sprintf('/api/me/team/members/%s/removal', $this->memberIdOf('assistant-user')), 'method' => 'GET'], self::valueAt($team, 'members', 1, '_links', 'removal'));
        $this->assertSame(['changeRoles', 'resetSecondFactor'], array_keys(Typed::array(self::valueAt($team, 'members', 4, '_links'))));
    }

    public function testAnAdministratorReadsWhatTheMemberStillHasInProgress(): void
    {
        $administrator = $this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin);
        $this->login($this->aMemberOfTheFixtures('leaving', Role::User, Role::Prospector, Role::PersonalData));
        $organization = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $contact = self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'organizationIds' => [$organization]]), 'id');
        $this->requestJson('POST', '/api/contacts/'.$contact.'/upcoming-exchanges', ['channel' => 'videoCall', 'occurredAt' => '2026-10-20T14:00:00+00:00', 'durationInMinutes' => 45, 'text' => 'Démonstration']);
        $this->requestJson('POST', '/api/contacts/'.$contact.'/to-dos', ['text' => 'Envoyer la proposition', 'dueOn' => '2026-10-16']);
        $this->requestJson('POST', '/api/contacts/'.$contact.'/to-dos', ['text' => 'Rappeler Ada', 'dueOn' => '2026-10-21']);
        $this->login($administrator);

        $removal = $this->requestJson('GET', sprintf('/api/me/team/members/%s/removal', $this->memberIdOf('leaving')));

        $this->assertResponseIsSuccessful();
        $this->assertSame(['upcomingExchanges' => 1, 'openToDos' => 2], $removal);
    }

    public function testAMemberWhoIsNoAdministratorCannotReadAMembersRemoval(): void
    {
        $this->login();

        $problem = $this->requestJson('GET', sprintf('/api/me/team/members/%s/removal', $this->memberIdOf('assistant-user')));

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    public function testAnAdministratorHasNoRemovalOfTheirOwn(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('GET', sprintf('/api/me/team/members/%s/removal', $this->memberIdOf('administrator')));

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    public function testTheRemovalOfAMemberNobodyKnowsInMyAccountIsRefused(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('GET', sprintf('/api/me/team/members/%s/removal', self::newIdentity()));

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    /**
     * @param array<string, mixed> $team
     *
     * @return list<string>
     */
    private function idsIn(array $team): array
    {
        return Typed::strings(array_column(Typed::documents($team['members']), 'id'));
    }

    /**
     * @return array<string, mixed>
     */
    private function userOf(string $memberId): array
    {
        return Typed::document(self::service(CognitoIdentityProviderClient::class)->adminGetUser(['UserPoolId' => self::service(UserPool::class)->id(), 'Username' => $memberId])->toArray());
    }
}
