<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Organizations\OrganizationsToLocateComposition;
use App\Prospecting\Input\OrganizationsToLocateQuery;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/organizations-to-locate`, for an AI (ADR 0163).
 */
#[Adapts('api_organizations_to_locate')]
final readonly class ListOrganizationsToLocateTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private OrganizationsToLocateComposition $organizationsToLocate,
        private ToolResults $results,
    ) {
    }

    /**
     * @param ?string $after the cursor of the next slice, read in the previous slice's `next` link
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'list-organizations-to-locate', description: 'List the organizations that the member\'s account prospects and that the map cannot place, because they have no geo point, so that their addresses get completed. Returns how many there are, and the organizations in slices, the most recent first.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(?string $after = null): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new OrganizationsToLocateQuery($after));

        return $this->results->of($this->organizationsToLocate->read($this->access->member()->memberId(), $query->after));
    }
}
