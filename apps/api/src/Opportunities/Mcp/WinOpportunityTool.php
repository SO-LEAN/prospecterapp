<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\WinOpportunity\WinOpportunity;

/** `POST /api/opportunities/{id}/won`, for an AI (ADR 0163). */
#[Adapts('api_opportunities_win')]
final readonly class WinOpportunityTool
{
    public function __construct(private OpportunityWrites $writes)
    {
    }

    /**
     * @param string $id the opportunity's id
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'mark-opportunity-won', description: 'Win an open opportunity. It leaves the pipeline. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function __invoke(string $id): array
    {
        return $this->writes->change(
            $id,
            static fn (OpportunitySheet $opportunity, string $memberId, \DateTimeImmutable $now): WinOpportunity => new WinOpportunity($memberId, $opportunity->id, $now),
        );
    }
}
