<?php

declare(strict_types=1);

namespace Tests\App\Connectors;

use App\Connectors\Persistence\DynamoConnectionStateRetriever;
use Prospecter\Core\Connectors\Application\Connection\MemberConnectionState;
use Prospecter\Core\Connectors\Domain\Model\ClientCredentials;
use Prospecter\Core\Connectors\Domain\Model\Connection;
use Prospecter\Core\Connectors\Domain\Model\Grant;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\RefreshToken;
use Prospecter\Core\Connectors\Domain\Model\Scope;
use Prospecter\Core\Connectors\Domain\Port\ProviderAccess;
use Prospecter\Core\Connectors\Domain\Repository\ConnectionRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever reads the state of the connections from the items that the repository writes, without restoring them
 * (ADR 0088).
 */
class DynamoConnectionStateRetrieverTest extends ApiTestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    public function testTheStatesAreReadInTheOrderOfTheMembersAsked(): void
    {
        $connected = self::aConnection();
        $lost = self::aConnection();
        $lost->check(new ClientCredentials(Provider::Google, 'another-client', 'another-secret'), self::service(ProviderAccess::class), new \DateTimeImmutable(self::AT));
        self::service(ConnectionRepository::class)->save($connected);
        self::service(ConnectionRepository::class)->save($lost);

        $read = $this->retriever()->ofMembers([$lost->member(), new MemberId(self::newIdentity()), $connected->member()], Provider::Google);

        $this->assertEquals(
            [new MemberConnectionState($lost->member()->value, 'toReconnect'), new MemberConnectionState($connected->member()->value, 'connected')],
            $read->members,
        );
    }

    private function retriever(): DynamoConnectionStateRetriever
    {
        return new DynamoConnectionStateRetriever(self::tableOf('connectors'));
    }

    private static function aConnection(): Connection
    {
        $grant = new Grant(new Email('michel@exemple.fr'), new RefreshToken('a-refresh-token'), Scope::Calendar);

        return Connection::establish(new Gesture(new AccountId(self::newIdentity()), new MemberId(self::newIdentity()), new \DateTimeImmutable(self::AT)), new ClientCredentials(Provider::Google, 'a-client', 'a-secret'), $grant);
    }
}
