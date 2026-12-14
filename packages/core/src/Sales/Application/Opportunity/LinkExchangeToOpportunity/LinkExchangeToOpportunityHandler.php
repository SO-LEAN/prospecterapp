<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToOpportunity;

use Prospecter\Core\Sales\Domain\Exception\UnknownExchange;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\LinkableExchange;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Port\LinkableExchanges;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class LinkExchangeToOpportunityHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Sellers $sellers,
        private LinkableExchanges $exchanges,
        private Events $events,
    ) {
    }

    public function __invoke(LinkExchangeToOpportunity $command): void
    {
        $member = new MemberId($command->memberId);
        $accountId = $this->sellers->accountOf($member);
        $opportunity = $this->opportunities->get($accountId, new OpportunityId($command->opportunityId));
        $opportunity->linkExchange($this->linkable($accountId, new ExchangeId($command->exchangeId)), $member, $command->executedAt);
        $this->opportunities->save($opportunity);
        $this->publishWhatHappenedTo($opportunity);
    }

    /**
     * @throws UnknownExchange
     */
    private function linkable(AccountId $accountId, ExchangeId $exchange): LinkableExchange
    {
        return $this->exchanges->exchange($accountId, $exchange) ?? throw UnknownExchange::identifiedBy($exchange);
    }
}
