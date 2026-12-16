<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Opportunities\Input\SleepingOpportunitiesQuery;
use App\Opportunities\Resource\DealPartyResource;
use App\Opportunities\Resource\SleepingOpportunitiesLinksResource;
use App\Opportunities\Resource\SleepingOpportunitiesResource;
use App\Opportunities\Resource\SleepingOpportunityLinksResource;
use App\Opportunities\Resource\SleepingOpportunityResource;
use App\Security\User;
use App\Shared\Links;
use Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities\ConsultSleepingOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities\KeptSleepingOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities\SleepingOpportunity;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes the account's sleeping opportunities (ADR 0217). Sales tells which ones sleep and for how long. Prospecting
 * names their organizations (`OrganizationNames`).
 */
final readonly class SleepingOpportunitiesComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $consultSleepingOpportunities,
        private OrganizationNames $organizationNames,
        private Links $links,
        private ClockInterface $clock,
    ) {
    }

    public function read(User $reader, SleepingOpportunitiesQuery $query): SleepingOpportunitiesResource
    {
        $kept = new KeptSleepingOpportunities();
        $this->consultSleepingOpportunities->__invoke(new ConsultSleepingOpportunities($reader->memberId(), $query->read($this->clock->now()), $query->asleepAfterDays), $kept);
        $opportunities = $kept->sleeping->opportunities ?? [];
        $names = $this->organizationNames->of($reader->accountId(), array_map(static fn (SleepingOpportunity $opportunity): string => $opportunity->organizationId, $opportunities));

        return new SleepingOpportunitiesResource(
            $query->asleepAfterDays,
            array_map(fn (SleepingOpportunity $opportunity): SleepingOpportunityResource => new SleepingOpportunityResource(
                $opportunity->id,
                $opportunity->name,
                new DealPartyResource($opportunity->organizationId, $names[$opportunity->organizationId] ?? null),
                $opportunity->stage,
                $opportunity->daysAsleep,
                new SleepingOpportunityLinksResource($this->links->to('api_opportunities_show', ['id' => $opportunity->id])),
            ), $opportunities),
            new SleepingOpportunitiesLinksResource($this->links->to('api_me_sleeping_opportunities', $query->asked())),
        );
    }
}
