<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\EraseOpportunity;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class EraseOpportunityHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Sellers $sellers,
        private Events $events,
    ) {
    }

    public function __invoke(EraseOpportunity $command): void
    {
        $member = new MemberId($command->memberId);
        $opportunity = $this->opportunities->get($this->sellers->accountOf($member), new OpportunityId($command->opportunityId));
        $opportunity->erase($member, $command->executedAt);
        $this->opportunities->remove($opportunity);
        $this->publishWhatHappenedTo($opportunity);
    }
}
