<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\WinOpportunity;

use Prospecter\Core\Sales\Domain\Exception\UnknownOpportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class WinOpportunityHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Sellers $sellers,
        private Events $events,
    ) {
    }

    public function __invoke(WinOpportunity $command): void
    {
        $member = new MemberId($command->memberId);
        $id = new OpportunityId($command->opportunityId);
        $opportunity = $this->opportunities->find($this->sellers->accountOf($member), $id) ?? throw UnknownOpportunity::identifiedBy($id);
        $opportunity->win($member, $command->executedAt);
        $this->opportunities->save($opportunity);
        $this->publishWhatHappenedTo($opportunity);
    }
}
