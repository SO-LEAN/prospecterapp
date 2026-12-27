<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\LoseOpportunityOfUnprospectedOrganization;

use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class LoseOpportunityOfUnprospectedOrganizationHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Events $events,
    ) {
    }

    public function __invoke(LoseOpportunityOfUnprospectedOrganization $command): void
    {
        $opportunity = $this->opportunities->find(new AccountId($command->accountId), new OpportunityId($command->opportunityId));

        if (true === $opportunity?->isOpen()) {
            $opportunity->abandon($command->executedAt);
            $this->opportunities->save($opportunity);
            $this->publishWhatHappenedTo($opportunity);
        }
    }
}
