<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Organizations\TaggedOrganizationsComposition;
use App\Prospecting\Input\TaggedOrganizationListQuery;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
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
     * @param string  $tags            the chosen tags, 1 to 5: their names without their mark, separated by commas (ESN,67)
     * @param ?string $after           the next slice's cursor, read in the previous slice's link `next`
     * @param string  $order           newest (the default): the organizations most recently prospected first; lastExchangeAscending: the oldest last exchange first, those without one before; lastExchangeDescending: the latest last exchange first, those without one after; warmest: the warmest first, those without a conversation after; coldest: those without a conversation first, then the coldest
     * @param bool    $withoutNextStep only the organizations with neither an exchange to come nor an open to-do
     * @param string  $status          only the organizations with one of these prospecting statuses, separated by commas: neverContacted, contacted, inConversation, client. All of them when empty
     * @param string  $temperature     only the organizations with one of these temperatures, separated by commas: hot, warm, mild, cool, cold, none. All of them when empty
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'search-organizations-by-tags', description: 'List and count the organizations my account prospects that carry every chosen tag, put by hand, set by where they are or by their prospecting status, with their location, their tags and where my account stands with each one (last and next exchange, open to-dos, prospecting status, temperature), by slices, the most recent first unless another order is asked for. The prospecting status and temperature filters, and the filter of those without a next step, keep fewer of them. Choose 1 to 5 tags, by their names without their mark, separated by commas. list-suggested-tags gives the proposed tags, and lists separately the automatic ones to search the organizations by (ofOrganizations).', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $tags, ?string $after = null, string $order = 'newest', bool $withoutNextStep = false, string $status = '', string $temperature = ''): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new TaggedOrganizationListQuery($tags, $after, $order, $withoutNextStep, $status, $temperature));

        return $this->results->of($this->organizations->search($this->access->member()->memberId(), $this->access->member()->accountId(), $query));
    }
}
