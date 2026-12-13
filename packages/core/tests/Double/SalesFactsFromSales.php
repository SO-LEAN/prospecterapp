<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\Reporting\Domain\Model\OpportunityId;
use Prospecter\Core\Reporting\Domain\Model\StagePassage;
use Prospecter\Core\Reporting\Domain\Port\SalesFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\KeptOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFactsService;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\OpportunityFactsResponse;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer, for the scenarios (ADR 0045, 0089, 0099). It lists the facts that Sales gives again,
 * slice by slice, in Reporting's terms.
 */
final readonly class SalesFactsFromSales implements SalesFacts
{
    private const int SLICE = 100;

    public function __construct(private ListOpportunityFactsService $listOpportunityFactsService)
    {
    }

    public function opportunitiesOf(AccountId $accountId): iterable
    {
        $after = null;

        do {
            $kept = new KeptOpportunityFacts();
            ($this->listOpportunityFactsService)(new ListOpportunityFacts($accountId->value, $after, self::SLICE), $kept);

            yield from array_map(static fn (OpportunityFactsResponse $facts): OpportunityFact => new OpportunityFact(
                $accountId,
                new OpportunityId($facts->opportunityId),
                $facts->revision,
                $facts->present,
                StagePassage::through($facts->stages, $facts->stagesEnteredAt, $facts->closedAt),
                $facts->outcome,
                $facts->lossReason,
            ), $kept->facts);

            $after = $kept->next;
        } while (null !== $after);
    }
}
