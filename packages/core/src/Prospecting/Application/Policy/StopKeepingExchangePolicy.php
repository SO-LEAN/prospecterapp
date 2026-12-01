<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchange\StopKeepingExchange;
use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When the account stops prospecting an organization, the organization stops keeping its exchanges (ADR 0074), one
 * command per exchange it keeps (ADR 0243).
 */
final readonly class StopKeepingExchangePolicy implements Policy
{
    public function __construct(private ExchangeIdsRetriever $exchanges)
    {
    }

    /**
     * @return array<string, StopKeepingExchange> by exchange
     */
    public function __invoke(ProspectingStopped $event): array
    {
        $commands = [];

        foreach ($this->exchanges->keptFor($event->organization) as $exchange) {
            $commands[$exchange] = new StopKeepingExchange(
                memberId: $event->by->value,
                organizationId: $event->organization->value,
                exchangeId: $exchange,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
