<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Opportunities\Resource\LinkedExchangeLinksResource;
use App\Opportunities\Resource\LinkedExchangeResource;
use App\Opportunities\Resource\OpportunityLinksResource;
use App\Security\IntentLinks;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity\ConsultOpportunityOutput;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/**
 * Keeps the opportunity the core presents, and links what its state offers now (ADR 0263).
 */
final class OpportunityPresenter implements ConsultOpportunityOutput
{
    public private(set) OpportunitySheet $opportunity;

    public function __construct(
        private readonly Links $routes,
        private readonly IntentLinks $intentLinks,
    ) {
    }

    public function present(OpportunitySheet $opportunity): void
    {
        $this->opportunity = $opportunity;
    }

    public function linksOf(OpportunitySheet $opportunity): OpportunityLinksResource
    {
        return new OpportunityLinksResource(
            self: $this->routes->to('api_opportunities_show', ['id' => $opportunity->id]),
            organization: $this->routes->to('api_organizations_show', ['id' => $opportunity->organizationId]),
            endClient: null === $opportunity->endClientId ? null : $this->routes->to('api_organizations_show', ['id' => $opportunity->endClientId]),
            interlocutor: null === $opportunity->interlocutorId ? null : $this->routes->to('api_contacts_show', ['id' => $opportunity->interlocutorId]),
            openedFrom: null === $opportunity->openedFromExchangeId ? null : $this->routes->to('api_exchanges_show', ['id' => $opportunity->openedFromExchangeId]),
            move: $this->offered($opportunity, 'MoveOpportunity', 'api_opportunities_move'),
            win: $this->offered($opportunity, 'WinOpportunity', 'api_opportunities_win'),
            lose: $this->offered($opportunity, 'LoseOpportunity', 'api_opportunities_lose'),
            revise: $this->offered($opportunity, 'ReviseOpportunity', 'api_opportunities_revise'),
            erase: $this->offered($opportunity, 'EraseOpportunity', 'api_opportunities_erase'),
        );
    }

    /**
     * @return list<LinkedExchangeResource>
     */
    public function exchangesOf(OpportunitySheet $opportunity): array
    {
        $unlinks = $this->intentLinks->shows('UnlinkExchange', $opportunity->possibleIntents);

        return array_map(fn (string $exchange): LinkedExchangeResource => new LinkedExchangeResource($exchange, new LinkedExchangeLinksResource(
            self: $this->routes->to('api_exchanges_show', ['id' => $exchange]),
            unlink: $unlinks ? $this->routes->to('api_opportunities_unlink_exchange', ['id' => $opportunity->id, 'exchangeId' => $exchange]) : null,
        )), $opportunity->exchangeIds);
    }

    /**
     * The link of an intent the opportunity's state offers now.
     */
    private function offered(OpportunitySheet $opportunity, string $intent, string $route): ?LinkResource
    {
        return $this->intentLinks->shows($intent, $opportunity->possibleIntents) ? $this->routes->to($route, ['id' => $opportunity->id]) : null;
    }
}
