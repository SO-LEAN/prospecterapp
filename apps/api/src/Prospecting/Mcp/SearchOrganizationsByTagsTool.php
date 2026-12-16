<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Organizations\TaggedOrganizationsComposition;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use App\Tags\Input\ChosenTagsQuery;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/tagged-organizations`, for an AI (ADR 0163).
 */
#[Adapts('api_organizations_search_by_tags')]
final readonly class SearchOrganizationsByTagsTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private TaggedOrganizationsComposition $organizations,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string  $tags  the chosen tags, 1 to 5: their names without their mark, separated by commas (ESN,67)
     * @param ?string $after the next slice's cursor, read in the previous slice's link `next`
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'search-organizations-by-tags', description: 'List and count the organizations my account prospects that carry every chosen tag, put by hand, set by where they are or by their prospecting status, with their location and tags, the most recent first, by slices. Choose 1 to 5 tags, by their names without their mark, separated by commas. list-suggested-tags gives the proposed tags, and lists separately the automatic ones to search the organizations by (ofOrganizations).', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $tags, ?string $after = null): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new ChosenTagsQuery($tags, $after));

        return $this->results->of($this->organizations->search($this->access->member()->memberId(), $query->chosen(), $query->tags, $query->after));
    }
}
