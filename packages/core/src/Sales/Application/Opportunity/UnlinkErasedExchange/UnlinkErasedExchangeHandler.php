<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\UnlinkErasedExchange;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Nobody unlinks an exchange that Prospecting erased. An opportunity erased meanwhile, or that no longer links the
 * exchange, leaves nothing to do.
 */
final readonly class UnlinkErasedExchangeHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Events $events,
    ) {
    }

    public function __invoke(UnlinkErasedExchange $command): void
    {
        $exchange = new ExchangeId($command->exchangeId);
        $opportunity = $this->opportunities->find(new AccountId($command->accountId), new OpportunityId($command->opportunityId));

        if (true === $opportunity?->links($exchange)) {
            $opportunity->unlinkExchange($exchange, null, $command->executedAt);
            $this->opportunities->save($opportunity);
            $this->publishWhatHappenedTo($opportunity);
        }
    }
}
