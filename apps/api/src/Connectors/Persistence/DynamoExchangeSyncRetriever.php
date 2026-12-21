<?php

declare(strict_types=1);

namespace App\Connectors\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Connectors\Application\Calendar\ExchangeInMyCalendar;
use Prospecter\Core\Connectors\Application\Calendar\ExchangeSync;
use Prospecter\Core\Connectors\Application\Port\ExchangeSyncRetriever;
use Prospecter\Core\Connectors\Domain\Model\ConnectionState;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\SyncState;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads an exchange's push state in the `EXCHANGE#<exchange>` item that `DynamoCalendarEntryRepository` writes, and
 * the member's connection in the `MEMBER#<member>` item that `DynamoConnectionRepository` writes, without restoring
 * them (ADR 0088, 0133). An entry written before ADR 0133 reads as synced.
 */
final readonly class DynamoExchangeSyncRetriever implements ExchangeSyncRetriever
{
    public function __construct(#[Target] private Table $connectorsTable)
    {
    }

    public function inMyCalendar(ExchangeId $exchange, MemberId $member, Provider $provider): ?ExchangeInMyCalendar
    {
        $item = $this->connectorsTable->item(ConnectorsKeys::member($member->value), ConnectorsKeys::connection($provider->value));
        if (null === $item) {
            return null;
        }

        $connection = Typed::document($item['connection']);

        return new ExchangeInMyCalendar($provider->value, ConnectionState::from(Typed::string($connection['state'])), $this->keptSync($exchange, $member));
    }

    private function keptSync(ExchangeId $exchange, MemberId $member): ?ExchangeSync
    {
        $item = $this->connectorsTable->query(ConnectorsKeys::exchange($exchange->value))[0] ?? null;
        $entry = null === $item ? null : Typed::document($item['entry']);
        if (null === $entry || $member->value !== $entry['member']) {
            return null;
        }

        $since = Typed::stringOrNull($entry['since'] ?? null);

        return new ExchangeSync(Typed::string($entry['provider']), Typed::stringOrNull($entry['state'] ?? null) ?? SyncState::Synced->value, null === $since ? null : Documents::momentOf($since), Typed::stringOrNull($entry['reason'] ?? null));
    }
}
