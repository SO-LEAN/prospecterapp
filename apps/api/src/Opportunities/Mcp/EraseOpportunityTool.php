<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Sales\Application\Opportunity\EraseOpportunity\EraseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/** `DELETE /api/opportunities/{id}`, for an AI (ADR 0163). The AI asks its member before it calls this tool. */
#[Adapts('api_opportunities_erase')]
final readonly class EraseOpportunityTool
{
    public function __construct(private OpportunityWrites $writes)
    {
    }

    /**
     * @param string $id the opportunity's id
     */
    #[McpTool(name: 'delete-opportunity', description: 'Erase an opportunity, open or closed. Returns nothing.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: false, openWorldHint: false))]
    public function __invoke(string $id): void
    {
        $this->writes->changed(
            $id,
            static fn (OpportunitySheet $opportunity, string $memberId, \DateTimeImmutable $now): EraseOpportunity => new EraseOpportunity($memberId, $opportunity->id, $now),
        );
    }
}
