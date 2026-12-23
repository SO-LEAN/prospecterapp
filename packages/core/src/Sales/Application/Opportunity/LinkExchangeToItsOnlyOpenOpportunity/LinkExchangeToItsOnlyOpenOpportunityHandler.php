<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToItsOnlyOpenOpportunity;

use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\LinkableExchange;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Port\LinkableExchanges;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class LinkExchangeToItsOnlyOpenOpportunityHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private OpportunitySheetRetriever $opportunitySheetRetriever,
        private LinkableExchanges $exchanges,
        private Events $events,
    ) {
    }

    public function __invoke(LinkExchangeToItsOnlyOpenOpportunity $command): void
    {
        $accountId = new AccountId($command->accountId);
        $exchange = $this->exchanges->exchange($accountId, new ExchangeId($command->exchangeId));
        if (null === $exchange) {
            return;
        }
        $open = $this->openOpportunitiesOf($accountId, $exchange);
        $opportunity = 1 === count($open) ? $this->opportunities->find($accountId, new OpportunityId($open[0])) : null;
        if (null === $opportunity || $opportunity->links($exchange->id)) {
            return;
        }
        $opportunity->linkExchange($exchange, null, $command->executedAt);
        $this->opportunities->save($opportunity);
        $this->publishWhatHappenedTo($opportunity);
    }

    /**
     * @return list<string> the opportunities' ids, each once
     */
    private function openOpportunitiesOf(AccountId $accountId, LinkableExchange $exchange): array
    {
        $open = [];
        foreach ($exchange->organizations as $organization) {
            foreach ($this->opportunitySheetRetriever->involving($accountId, $organization) as $opportunity) {
                if (null === $opportunity->outcome) {
                    $open[$opportunity->id] = $opportunity->id;
                }
            }
        }

        return array_values($open);
    }
}
