<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\Input\StageInput;
use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Sales\Application\Opportunity\MoveOpportunity\MoveOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/** `PATCH /api/opportunities/{id}/stage`, for an AI (ADR 0163). */
#[Adapts('api_opportunities_move')]
final readonly class MoveOpportunityTool
{
    public function __construct(private OpportunityWrites $writes)
    {
    }

    /**
     * @param string $id    the opportunity's id
     * @param string $stage discovery, qualification, proposal, clientInterviews or negotiation
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'set-opportunity-stage', description: 'Move an open opportunity to another stage, forward or back: discovery, qualification, proposal, clientInterviews or negotiation. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function __invoke(string $id, string $stage): array
    {
        return $this->writes->write(
            $id,
            new StageInput($stage),
            static fn (StageInput $input, OpportunitySheet $opportunity, string $memberId, \DateTimeImmutable $now): MoveOpportunity => new MoveOpportunity(memberId: $memberId, opportunityId: $opportunity->id, stage: $input->stage, executedAt: $now),
        );
    }
}
