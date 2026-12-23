<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts;

interface ListOpportunityFactsService
{
    public function __invoke(ListOpportunityFacts $query, ListOpportunityFactsOutput $output): void;
}
