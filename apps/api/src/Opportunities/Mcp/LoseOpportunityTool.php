<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\Input\LossInput;
use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Sales\Application\Opportunity\LoseOpportunity\LoseOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;

/** `POST /api/opportunities/{id}/lost`, for an AI (ADR 0163). */
#[Adapts('api_opportunities_lose')]
final readonly class LoseOpportunityTool
{
    public function __construct(private OpportunityWrites $writes)
    {
    }

    /**
     * @param string  $id      the opportunity's id
     * @param string  $reason  price, timing, anotherCandidateChosen, projectAbandoned or other
     * @param ?string $comment what the member says about it
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'mark-opportunity-lost', description: 'Lose an open opportunity, for a reason. It leaves the pipeline. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function __invoke(string $id, string $reason, ?string $comment = null): array
    {
        return $this->writes->write(
            $id,
            new LossInput($reason, $comment),
            static fn (LossInput $input, OpportunitySheet $opportunity, string $memberId, \DateTimeImmutable $now): LoseOpportunity => new LoseOpportunity(memberId: $memberId, opportunityId: $opportunity->id, reason: $input->reason, comment: $input->comment, executedAt: $now),
        );
    }
}
