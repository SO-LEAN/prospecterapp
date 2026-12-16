<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The exchanges a follow-up is computed from. A timeline's index may lag behind, so the exchange whose change asks
 * for the follow-up is read by its key, in place of what the index shows of it. An exchange erased since is left out.
 */
final readonly class LatestExchanges
{
    public function __construct(private HeldExchangeRetriever $heldExchanges)
    {
    }

    /**
     * @param list<HeldExchange> $indexed the exchanges as a timeline's index shows them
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
