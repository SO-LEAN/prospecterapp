<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewPipeline;

use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewPipelineHandler implements QueryHandler
{
    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
    ) {
    }

    public function __invoke(ViewPipeline $query, ViewPipelineOutput $output): void
    {
        $output->present(Pipeline::of($this->opportunities->openOf($this->sellers->accountOf(new MemberId($query->memberId))), $query->after));
    }
}
