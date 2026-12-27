<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunityHistory;

use Prospecter\Core\Sales\Application\Opportunity\HistoryFilter;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewOpportunityHistoryHandler implements QueryHandler
{
    private const int PER_SLICE = 20;

    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
    ) {
    }

    public function __invoke(ViewOpportunityHistory $query, ViewOpportunityHistoryOutput $output): void
    {
        $output->present($this->opportunities->historyOf(
            $this->sellers->accountOf(new MemberId($query->memberId)),
            new HistoryFilter($query->outcome, $query->closedFrom, $query->closedTo),
            $query->after,
            self::PER_SLICE,
        ));
    }
}
