<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Opportunities\Resource\ExchangeOpportunityLinksResource;
use App\Opportunities\Resource\ExchangeOpportunityResource;
use App\Security\IntentLinks;
use App\Shared\Links;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\ConsultOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\KeptOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\OpportunityInList;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The opportunities an exchange's sheet offers to link it to: Sales' opportunities of each organization that keeps
 * the exchange, each once, and whether each one's timeline shows it.
 */
final readonly class OpportunitiesOfAnExchange
{
    public function __construct(
        #[Target]
        private QueryHandler $consultOpportunities,
        private Links $links,
        private IntentLinks $intentLinks,
    ) {
    }

    /**
     * @param list<string> $organizationIds the organizations that keep the exchange
     *
     * @return list<ExchangeOpportunityResource>
     */
    public function of(string $reader, string $exchangeId, array $organizationIds): array
    {
        $opportunities = [];
        foreach ($organizationIds as $organizationId) {
            foreach ($this->ofOrganization($reader, $organizationId) as $opportunity) {
                $opportunities[$opportunity->id] = $opportunity;
            }
        }

        return array_values(array_map(fn (OpportunitySheet $opportunity): ExchangeOpportunityResource => $this->resourceOf($opportunity, $exchangeId), $opportunities));
    }

    /**
     * @return list<OpportunitySheet>
     */
    private function ofOrganization(string $reader, string $organizationId): array
    {
        $kept = new KeptOpportunities();
        $this->consultOpportunities->__invoke(new ConsultOpportunities($reader, organizationId: $organizationId), $kept);

        return array_map(static fn (OpportunityInList $shown): OpportunitySheet => $shown->opportunity, $kept->opportunities ?? []);
    }

    private function resourceOf(OpportunitySheet $opportunity, string $exchangeId): ExchangeOpportunityResource
    {
        $linked = in_array($exchangeId, $opportunity->exchangeIds, true);
        $path = ['id' => $opportunity->id, 'exchangeId' => $exchangeId];

        return new ExchangeOpportunityResource($opportunity->id, $opportunity->name, $opportunity->outcome, $linked, new ExchangeOpportunityLinksResource(
            self: $this->links->to('api_opportunities_show', ['id' => $opportunity->id]),
            link: !$linked && $this->intentLinks->shows('LinkExchange', $opportunity->possibleIntents) ? $this->links->to('api_opportunities_link_exchange', $path) : null,
            unlink: $linked && $this->intentLinks->shows('UnlinkExchange', $opportunity->possibleIntents) ? $this->links->to('api_opportunities_unlink_exchange', $path) : null,
        ));
    }
}
