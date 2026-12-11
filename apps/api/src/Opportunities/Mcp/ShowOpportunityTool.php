<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\OpportunityComposition;
use App\Opportunities\OpportunityResolver;
use App\Opportunities\OpportunityVoter;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/opportunities/{id}`, for an AI (ADR 0163).
 */
#[Adapts('api_opportunities_show')]
final readonly class ShowOpportunityTool
{
    public function __construct(
        private ToolAccess $access,
        private OpportunityResolver $opportunities,
        private OpportunityComposition $composition,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string $id the opportunity's id
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get-opportunity', description: 'Get an opportunity: its organization, interlocutor, engagement, timeline and outcome, and what can be done with it. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $id): array
    {
        $opportunity = $this->opportunities->read($this->access->member(), $id);
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $this->access->denyUnlessGranted(OpportunityVoter::ACCESS, $opportunity);

        return $this->results->of($this->composition->read($this->access->member()->memberId(), $opportunity->id));
    }
}
