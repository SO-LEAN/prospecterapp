<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\UnlinkExchangeFromOpportunity\UnlinkExchangeFromOpportunity;

/** `DELETE /api/opportunities/{id}/exchanges/{exchangeId}`, for an AI (ADR 0163). */
#[Adapts('api_opportunities_unlink_exchange')]
final readonly class UnlinkExchangeFromOpportunityTool
{
    public function __construct(private OpportunityWrites $writes)
    {
    }

    /**
     * @param string $id         the opportunity's id
     * @param string $exchangeId the id of an exchange its timeline shows
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'detach-exchange-from-opportunity', description: 'Take an exchange off an opportunity\'s timeline. The exchange itself stays. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false))]
    public function __invoke(string $id, string $exchangeId): array
    {
        return $this->writes->change(
            $id,
            static fn (OpportunitySheet $opportunity, string $memberId, \DateTimeImmutable $now): UnlinkExchangeFromOpportunity => new UnlinkExchangeFromOpportunity(memberId: $memberId, opportunityId: $opportunity->id, exchangeId: $exchangeId, executedAt: $now),
        );
    }
}
