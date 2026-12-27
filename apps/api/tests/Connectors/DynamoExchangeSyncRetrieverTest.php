<?php

declare(strict_types=1);

namespace Tests\App\Connectors;

use App\Connectors\Persistence\ConnectorsKeys;
use App\Connectors\Persistence\DynamoExchangeSyncRetriever;
use App\Shared\Typed;
use Prospecter\Core\Connectors\Application\Calendar\ExchangeSync;
use Prospecter\Core\Connectors\Application\Port\ExchangeSyncRetriever;
use Prospecter\Core\Connectors\Domain\Model\CalendarEntry;
use Prospecter\Core\Connectors\Domain\Model\Channel;
use Prospecter\Core\Connectors\Domain\Model\ClientCredentials;
use Prospecter\Core\Connectors\Domain\Model\Connection;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\ExchangeStatus;
use Prospecter\Core\Connectors\Domain\Model\Grant;
use Prospecter\Core\Connectors\Domain\Model\HeldExchange;
use Prospecter\Core\Connectors\Domain\Model\OrganizationId;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\RefreshToken;
use Prospecter\Core\Connectors\Domain\Model\Scope;
use Prospecter\Core\Connectors\Domain\Repository\CalendarEntryRepository;
use Prospecter\Core\Connectors\Domain\Repository\ConnectionRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * An exchange as a member's calendar holds it: its push state, kept by its entry, read with the member's connection
 * (ADR 0088, 0133).
 */
class DynamoExchangeSyncRetrieverTest extends ApiTestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    public function testAPushedExchangeReadsAsSynced(): void
    {
        $connection = $this->aConnectionSaved();
        $exchange = self::heldExchangeOf($connection->member());
        $this->pushed($exchange);

        $this->assertEquals(
            new ExchangeSync('google', 'synced', new \DateTimeImmutable(self::AT), null),
            $this->retriever()->inMyCalendar($exchange->id, $connection->member(), Provider::Google)?->sync(),
        );
    }

    public function testAMemberWithoutAConnectionHasNoCalendar(): void
    {
        $member = new MemberId(self::newIdentity());
        $exchange = self::heldExchangeOf($member);
        $this->pushed($exchange);

        $this->assertNull($this->retriever()->inMyCalendar($exchange->id, $member, Provider::Google));
    }

    public function testANeverPushedExchangeWaitsForAConnectionToReconnect(): void
    {
        $connection = $this->aConnectionSaved();
        $this->toReconnect($connection);

        $this->assertEquals(
            new ExchangeSync('google', 'pending', null, 'toReconnect'),
            $this->retriever()->inMyCalendar(new ExchangeId(self::newIdentity()), $connection->member(), Provider::Google)?->pending(),
        );
    }

    public function testAnotherMembersPushIsNotInMyCalendar(): void
    {
        $connection = $this->aConnectionSaved();
        $exchange = self::heldExchangeOf(new MemberId(self::newIdentity()));
        $this->pushed($exchange);

        $inMyCalendar = $this->retriever()->inMyCalendar($exchange->id, $connection->member(), Provider::Google);

        $this->assertNotNull($inMyCalendar);
        $this->assertNull($inMyCalendar->sync());
    }

    private function retriever(): ExchangeSyncRetriever
    {
        return new DynamoExchangeSyncRetriever(self::tableOf('connectors'));
    }

    private function aConnectionSaved(): Connection
    {
        $grant = new Grant(new Email('michel@exemple.fr'), new RefreshToken('a-refresh-token'), Scope::Calendar);
        $connection = Connection::establish(new Gesture(new AccountId(self::newIdentity()), new MemberId(self::newIdentity()), new \DateTimeImmutable(self::AT)), new ClientCredentials(Provider::Google, 'a-client', 'a-secret'), $grant);
        self::service(ConnectionRepository::class)->save($connection);

        return $connection;
    }

    private function pushed(HeldExchange $exchange): void
    {
        $entry = CalendarEntry::of($exchange, Provider::Google, null, new \DateTimeImmutable(self::AT));
        $entry->pushed($exchange, null, new \DateTimeImmutable(self::AT));
        $entry->releaseEvents();
        self::service(CalendarEntryRepository::class)->save($entry);
    }

    private static function heldExchangeOf(MemberId $holder): HeldExchange
    {
        return new HeldExchange(new ExchangeId(self::newIdentity()), new AccountId(self::newIdentity()), $holder, ExchangeStatus::Planned, Channel::VideoCall, new \DateTimeImmutable('2026-10-20 14:00 UTC'), 30, null, null, new OrganizationId(self::newIdentity()), 'ACME');
    }

    private function toReconnect(Connection $connection): void
    {
        $item = self::storedItem(self::tableOf('connectors'), ConnectorsKeys::member($connection->member()->value), ConnectorsKeys::connection(Provider::Google->value));
        $item['connection'] = ['state' => 'toReconnect'] + Typed::document($item['connection']);
        self::tableOf('connectors')->batch([$item], []);
    }
}
