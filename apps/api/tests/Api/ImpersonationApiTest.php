<?php

declare(strict_types=1);

namespace Tests\App\Api;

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
