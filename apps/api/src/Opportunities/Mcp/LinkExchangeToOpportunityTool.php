<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Sales\Application\Opportunity\LinkExchangeToOpportunity\LinkExchangeToOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/** `POST /api/opportunities/{id}/exchanges/{exchangeId}`, for an AI (ADR 0163). */
#[Adapts('api_opportunities_link_exchange')]
final readonly class LinkExchangeToOpportunityTool
{
    public function __construct(private OpportunityWrites $writes)
    {
    }

    /**
     * @param string $id         the opportunity's id
     * @param string $exchangeId the id of an exchange kept for the organization it deals with or its end client
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'attach-exchange-to-opportunity', description: 'Show a logged or planned exchange in an opportunity\'s timeline. A new exchange joins on its own the only open opportunity of its organizations: link it when they have several. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function __invoke(string $id, string $exchangeId): array
    {
        return $this->writes->change(
            $id,
            static fn (OpportunitySheet $opportunity, string $memberId, \DateTimeImmutable $now): LinkExchangeToOpportunity => new LinkExchangeToOpportunity(memberId: $memberId, opportunityId: $opportunity->id, exchangeId: $exchangeId, executedAt: $now),
        );
    }
}
