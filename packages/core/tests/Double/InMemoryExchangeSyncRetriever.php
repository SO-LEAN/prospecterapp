<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Connectors\Application\Calendar\ExchangeInMyCalendar;
use Prospecter\Core\Connectors\Application\Calendar\ExchangeSync;
use Prospecter\Core\Connectors\Application\Port\ExchangeSyncRetriever;
use Prospecter\Core\Connectors\Domain\Model\ConnectionState;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\SyncState;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the entries and the connections that the in-memory repository saved, as the adapter reads their items. Google
 * is the only provider, so a member's connection is the one at the provider asked.
 */
final readonly class InMemoryExchangeSyncRetriever implements ExchangeSyncRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function inMyCalendar(ExchangeId $exchange, MemberId $member, Provider $provider): ?ExchangeInMyCalendar
    {
        $connection = $this->database->connectionsOf($member->value)[0] ?? null;

        return null === $connection ? null : new ExchangeInMyCalendar($provider->value, StateOf::the($connection)->object('state', ConnectionState::class), $this->keptSync($exchange, $member));
    }

    private function keptSync(ExchangeId $exchange, MemberId $member): ?ExchangeSync
    {
        $entry = $this->database->calendarEntry($exchange->value);
        if (null === $entry || !$entry->member()->equals($member)) {
            return null;
        }

        $state = StateOf::the($entry);

        return new ExchangeSync($state->object('provider', Provider::class)->value, $state->object('state', SyncState::class)->value, $state->object('since', \DateTimeImmutable::class), $state->stringOrNull('reason'));
    }
}
