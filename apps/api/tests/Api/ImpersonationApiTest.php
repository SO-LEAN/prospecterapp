<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\CallsTheMcpServer;
use Tests\App\Base\ReadsResources;

/**
 * The super administrator takes a member's place: each call then runs as that member, with that member's rights alone
 * (ADR 0262, amended).
 */
#[Group('api')]
class ImpersonationApiTest extends ApiTestCase
{
    use CallsTheMcpServer;
    use ReadsResources;

    public function testTheSuperAdministratorSeesProspecterAsAMemberOfAnyAccount(): void
    {
        $this->aMemberOfAnotherAccount('member');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $account = $this->inThePlaceOf('member', 'GET', '/api/me');

        $this->assertResponseIsSuccessful();
        $this->assertSame('Another account', self::valueAt($account, 'organization', 'legalIdentity', 'corporateName'));
        $this->assertArrayNotHasKey('signUps', self::record(self::valueAt($account, '_links')));
    }

    public function testAnAdministratorOfAnAccountMayNotTakeAMembersPlace(): void
    {
        $this->aMemberOfTheFixtures('member', Role::User, Role::Prospector);
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->inThePlaceOf('member', 'GET', '/api/me');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame([403, 'roleNotAllowed', 'Your role does not allow this action.'], [$problem['status'], $problem['reason'], $problem['detail']]);
    }

    public function testTheSuperAdministratorTakesNoUnknownMembersPlace(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->client->setServerParameter('HTTP_X_SWITCH_USER', self::newIdentity());

        $problem = $this->requestJson('GET', '/api/me');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame([403, 'roleNotAllowed'], [$problem['status'], $problem['reason']]);
    }

    public function testTheSuperAdministratorIsThemselvesAgainOnceTheyLeaveTheMembersPlace(): void
    {
        $this->aMemberOfAnotherAccount('member');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->inThePlaceOf('member', 'GET', '/api/me');
        $this->client->setServerParameter('HTTP_X_SWITCH_USER', '');

        $account = $this->requestJson('GET', '/api/me');

        $this->assertSame('SOLEAN IT', self::valueAt($account, 'organization', 'legalIdentity', 'corporateName'));
        $this->assertSame(['href' => '/api/sign-ups', 'method' => 'GET'], self::valueAt($account, '_links', 'signUps'));
    }

    public function testAnAiNeverTakesAMembersPlace(): void
    {
        $this->aMemberOfAnotherAccount('member');
        $this->login($this->aSuperAdministrator('super-administrator'));
        $this->client->setServerParameter('HTTPS', 'on');
        $this->client->setServerParameter('HTTP_X_SWITCH_USER', $this->memberIdOf('member'));

        $result = $this->callWithoutHandshake('get-me');

        $this->assertSame('SOLEAN IT', self::valueAt($result, 'structuredContent', 'account'));
    }

    public function testTheSuperAdministratorFindsAMemberByTheirLoginEmail(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aSuperAdministrator('super-administrator'));

        $found = $this->requestJson('GET', '/api/members?loginEmail='.$member.'@another.test');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['id' => $member, '_links' => ['self' => ['href' => '/api/members?loginEmail='.$member.'@another.test', 'method' => 'GET']]], $found);
    }

    public function testNoMemberSignsInWithAnUnknownEmail(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('GET', '/api/members?loginEmail=nobody@another.test');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame([404, 'unknownLoginEmail', 'No member signs in with this email.'], [$problem['status'], $problem['reason'], $problem['detail']]);
    }

    public function testAPersonWhoSignedUpIsNoMemberToFind(): void
    {
        $this->signUpAndConfirm('julie@exemple.fr');
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('GET', '/api/members?loginEmail=julie@exemple.fr');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownLoginEmail', $problem['reason']);
    }

    public function testFindingAMemberNeedsAnEmail(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('GET', '/api/members?loginEmail=julie');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['loginEmail'], $this->violatedFields($problem));
    }

    public function testOnlyTheSuperAdministratorFindsAMember(): void
    {
        $member = $this->memberIdOf($this->aMemberOfAnotherAccount('member'));
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $problem = $this->requestJson('GET', '/api/members?loginEmail='.$member.'@another.test');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    public function testMyAccountLeadsTheSuperAdministratorToTheMembers(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $account = $this->requestJson('GET', '/api/me');

        $this->assertSame(['href' => '/api/members', 'method' => 'GET'], self::valueAt($account, '_links', 'members'));
    }

    public function testMyAccountLeadsNoAdministratorOfAnAccountToTheMembers(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $account = $this->requestJson('GET', '/api/me');

        $this->assertArrayNotHasKey('members', self::record(self::valueAt($account, '_links')));
    }

    private function signUpAndConfirm(string $email): void
    {
        $id = Typed::string($this->requestJson('POST', '/api/sign-ups', ['corporateName' => 'Atelier Martin', 'form' => 'SARL', 'email' => $email, 'password' => 'a long password'])['id'] ?? null);
        $this->requestJson('POST', sprintf('/api/sign-ups/%s/confirmation', $id), ['code' => '123456']);
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>
     */
    private function inThePlaceOf(string $reference, string $method, string $uri, ?array $payload = null): array
    {
        $this->client->setServerParameter('HTTP_X_SWITCH_USER', $this->memberIdOf($reference));

        return $this->requestJson($method, $uri, $payload);
    }
}
