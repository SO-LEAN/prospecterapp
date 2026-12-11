<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\OpportunityComposition;
use App\Prospecting\OrganizationResolver;
use App\Prospecting\OrganizationVoter;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/organizations/{id}/opportunities`, for an AI (ADR 0163).
 */
#[Adapts('api_organizations_opportunities')]
final readonly class ShowOrganizationOpportunitiesTool
{
    public function __construct(
        private ToolAccess $access,
        private OrganizationResolver $organizations,
        private OpportunityComposition $opportunities,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string $id the organization's id
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'list-organization-opportunities', description: 'Get an organization\'s opportunities, closed ones included: those it deals in, and those it is the end client of, via the IT services company that brings them. Returns the opportunities.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $id): array
    {
        $organization = $this->organizations->read($id);
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $this->access->denyUnlessGranted(OrganizationVoter::ACCESS, $organization);

        return $this->results->of($this->opportunities->ofOrganization($this->access->member()->memberId(), $organization->id));
    }
}
