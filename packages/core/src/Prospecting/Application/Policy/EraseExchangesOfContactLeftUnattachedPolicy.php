<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Exchange\EraseExchangesOfContactLeftUnattached\EraseExchangesOfContactLeftUnattached;
use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Event\UnattachedContactErased;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When nobody attached a contact in time, the exchanges kept for no organization go with them (ADR 0146), one command
 * per exchange with the contact (ADR 0243).
 */
final readonly class EraseExchangesOfContactLeftUnattachedPolicy implements Policy
{
    public function __construct(private ExchangeIdsRetriever $exchanges)
    {
    }

    /**
     * @return array<string, EraseExchangesOfContactLeftUnattached> by exchange
     */
    public function __invoke(UnattachedContactErased $event): array
    {
        $commands = [];

        foreach ($this->exchanges->withContact($event->contact, $event->accountId) as $exchange) {
            $commands[$exchange] = new EraseExchangesOfContactLeftUnattached(
                accountId: $event->accountId->value,
                holderId: $event->by->value,
                exchangeId: $exchange,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
