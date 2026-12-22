<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Policy;

use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\KeepExchangeFact\KeepExchangeFact;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class KeepExchangeFactPolicy implements Policy
{
    public function __invoke(ExchangeFactsChanged $event): KeepExchangeFact
    {
        return new KeepExchangeFact(
            accountId: $event->accountId,
            exchangeId: $event->exchangeId,
            revision: $event->revision,
            present: $event->present,
            status: $event->status,
            notedAt: $event->notedAt,
        );
    }
}
