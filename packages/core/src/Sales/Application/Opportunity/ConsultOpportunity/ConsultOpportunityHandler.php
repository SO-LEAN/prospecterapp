<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity;

use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultOpportunityHandler implements QueryHandler
{
    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
    ) {
    }

    public function __invoke(ConsultOpportunity $query, ConsultOpportunityOutput $output): void
    {
        $accountId = $this->sellers->accountOf(new MemberId($query->memberId));

        $output->present($this->opportunities->get($accountId, new OpportunityId($query->opportunityId)));
    }
}
