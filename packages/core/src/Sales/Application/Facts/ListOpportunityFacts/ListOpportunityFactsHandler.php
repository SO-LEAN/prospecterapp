<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Facts\ListOpportunityFacts;

use Prospecter\Core\Sales\Application\Port\OpportunityFactsRetriever;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFactsOutput;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFactsService;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ListOpportunityFactsHandler implements QueryHandler, ListOpportunityFactsService
{
    public function __construct(private OpportunityFactsRetriever $opportunityFactsRetriever)
    {
    }

    public function __invoke(ListOpportunityFacts $query, ListOpportunityFactsOutput $output): void
    {
        $slice = $this->opportunityFactsRetriever->sliceOf(new AccountId($query->accountId), $query->after, $query->max);

        $output->present($slice->content, $slice->next);
    }
}
