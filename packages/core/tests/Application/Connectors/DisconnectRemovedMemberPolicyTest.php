<?php

declare(strict_types=1);

namespace Tests\Core\Application\Connectors;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Connectors\Application\Connection\DisconnectTheRemovedMember\DisconnectTheRemovedMember;
use Prospecter\Core\Connectors\Application\Policy\DisconnectRemovedMemberPolicy;
use Prospecter\Core\Connectors\Domain\Model\ClientCredentials;
use Prospecter\Core\Connectors\Domain\Model\Connection;
use Prospecter\Core\Connectors\Domain\Model\Grant;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\RefreshToken;
use Prospecter\Core\Connectors\Domain\Model\Scope;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryAccountClientsRetriever;
use Tests\Core\Double\InMemoryConnectionRepository;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryMyConnectionsRetriever;

class DisconnectRemovedMemberPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string ADMINISTRATOR = '01960000-0000-7000-8000-000000000002';
    private const string REMOVED = '01960000-0000-7000-8000-000000000003';
    private const string ANOTHER_MEMBER = '01960000-0000-7000-8000-000000000004';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testEachConnectionOfTheRemovedMemberIsCutByItsOwnCommand(): void
    {
        $this->connect(self::REMOVED);
        $this->connect(self::ANOTHER_MEMBER);

        $this->assertEquals(['google' => new DisconnectTheRemovedMember(self::REMOVED, 'google', new \DateTimeImmutable(self::AT))], $this->policy()($this->memberRemoved()));
    }

    public function testAMemberWithoutConnectionSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->memberRemoved()));
    }

    private function connect(string $member): void
    {
        new InMemoryConnectionRepository($this->database)->save(Connection::establish(
            new Gesture(new AccountId(self::ACCOUNT), new MemberId($member), new \DateTimeImmutable('2026-11-20 09:00 UTC')),
            new ClientCredentials(Provider::Google, 'the-client', 'its-secret'),
            new Grant(new Email('michel@exemple.fr'), new RefreshToken('a-token'), Scope::Calendar),
        ));
    }

    private function policy(): DisconnectRemovedMemberPolicy
    {
        return new DisconnectRemovedMemberPolicy(new InMemoryMyConnectionsRetriever($this->database, new InMemoryAccountClientsRetriever($this->database)));
    }

    private function memberRemoved(): MemberRemoved
    {
        return new MemberRemoved(self::ACCOUNT, self::ADMINISTRATOR, self::REMOVED, new \DateTimeImmutable(self::AT));
    }
}
