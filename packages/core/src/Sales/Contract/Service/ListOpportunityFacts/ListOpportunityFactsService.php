<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

/**
 * A service Sales offers the other contexts (ADR 0045, 0089). It refuses nothing. An unknown account has no facts.
 */
interface ListOpportunityFactsService
{
    public function __invoke(ListOpportunityFacts $query, ListOpportunityFactsOutput $output): void;
}
