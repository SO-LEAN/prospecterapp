<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Policy;

use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToItsOnlyOpenOpportunity\LinkExchangeToItsOnlyOpenOpportunity;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When Prospecting logs, plans or imports an exchange, it joins the only open opportunity of its organizations. Its
 * first facts are its creation's: a later change of the exchange links it nowhere, so a member's unlinking stays.
 */
final readonly class LinkExchangeToItsOnlyOpenOpportunityPolicy implements Policy
{
    private const int CREATION = 1;

    public function __invoke(ExchangeFactsChanged $event): ?LinkExchangeToItsOnlyOpenOpportunity
    {
        if (!$event->present || self::CREATION !== $event->revision) {
            return null;
        }

        return new LinkExchangeToItsOnlyOpenOpportunity($event->accountId, $event->exchangeId, $event->occurredAt);
    }
}
