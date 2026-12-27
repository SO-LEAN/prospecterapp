<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A timeline's index may lag behind, so the changed exchange is read by its key in place of what the index shows.
 */
final readonly class LatestExchanges
{
    public function __construct(private HeldExchangeRetriever $heldExchanges)
    {
    }

    /**
     * @param list<HeldExchange> $indexed
     *
     * @return list<TrackedExchange>
     */
    public function tracked(AccountId $accountId, array $indexed, ?ExchangeId $changed): array
    {
        $exchanges = array_column(array_map(static fn (HeldExchange $exchange): array => [$exchange->id, $exchange], $indexed), 1, 0);

        if (null !== $changed) {
            unset($exchanges[$changed->value]);

            foreach ($this->heldExchanges->ofIds($accountId, [$changed]) as $exchange) {
                $exchanges[$exchange->id] = $exchange;
            }
        }

        return array_values(array_map(static fn (HeldExchange $exchange): TrackedExchange => $exchange->tracked(), $exchanges));
    }
}
