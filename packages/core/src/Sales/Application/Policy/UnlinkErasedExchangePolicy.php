<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Policy;

use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\UnlinkErasedExchange\UnlinkErasedExchange;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfExchangeRetriever;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * When Prospecting erases an exchange, it leaves the timeline of each opportunity that links it, one command per
 * opportunity.
 */
final readonly class UnlinkErasedExchangePolicy implements Policy
{
    public function __construct(private OpportunitiesOfExchangeRetriever $opportunities)
    {
    }

    /**
     * @return array<string, UnlinkErasedExchange> by opportunity
     */
    public function __invoke(ExchangeFactsChanged $event): array
    {
        if ($event->present) {
            return [];
        }
        $commands = [];

        foreach ($this->opportunities->linking(new AccountId($event->accountId), new ExchangeId($event->exchangeId)) as $opportunity) {
            $commands[$opportunity] = new UnlinkErasedExchange(accountId: $event->accountId, opportunityId: $opportunity, exchangeId: $event->exchangeId, executedAt: $event->occurredAt);
        }

        return $commands;
    }
}
