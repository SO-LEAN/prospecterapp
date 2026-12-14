<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Port\WonOpportunities;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\KeptOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFacts;
use Prospecter\Core\Sales\Contract\Service\ListOpportunityFacts\ListOpportunityFactsService;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer, for the scenarios (ADR 0045, 0089, 0263). It reads the facts that Sales lists, slice
 * by slice, and keeps the opportunities won, by the organization each deals with.
 */
final readonly class SalesWonOpportunities implements WonOpportunities
{
    private const int SLICE = 100;
    private const string WON = 'won';

    public function __construct(private ListOpportunityFactsService $listOpportunityFactsService)
    {
    }

    public function byOrganizationOf(AccountId $accountId): array
    {
        $won = [];
        $after = null;

        do {
            $kept = new KeptOpportunityFacts();
            ($this->listOpportunityFactsService)(new ListOpportunityFacts($accountId->value, $after, self::SLICE), $kept);

            foreach ($kept->facts as $facts) {
                if (self::WON === $facts->outcome && null !== $facts->organizationId) {
                    $won[$facts->organizationId][] = new OpportunityId($facts->opportunityId);
                }
            }

            $after = $kept->next;
        } while (null !== $after);

        return $won;
    }
}
