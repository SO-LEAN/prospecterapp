<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchanges\StopKeepingExchanges;
use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When the account stops prospecting an organization, the organization stops keeping its exchanges (ADR 0074), one
 * command per exchange it keeps (ADR 0243).
 */
final readonly class StopKeepingExchangesPolicy implements Policy
{
    public function __construct(private ExchangeIdsRetriever $exchanges)
    {
    }

    /**
     * @return array<string, StopKeepingExchanges> by exchange
     */
    public function __invoke(ProspectingStopped $event): array
    {
        $commands = [];

        foreach ($this->exchanges->keptFor($event->organization) as $exchange) {
            $commands[$exchange] = new StopKeepingExchanges(
                memberId: $event->by->value,
                organizationId: $event->organization->value,
                exchangeId: $exchange,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
