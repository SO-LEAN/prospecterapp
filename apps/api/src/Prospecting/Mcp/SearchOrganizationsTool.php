<?php

declare(strict_types=1);

namespace App\Prospecting\Mcp;

use App\Organizations\OrganizationSearchComposition;
use App\Prospecting\Input\OrganizationListQuery;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/organizations`, for an AI (ADR 0163).
 */
#[Adapts('api_organizations_search')]
final readonly class SearchOrganizationsTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private OrganizationSearchComposition $organizations,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string  $q               the start of the searched organizations' corporate name, email or city, or of their contacts' first or last names. All organizations when empty
     * @param ?string $after           the cursor of the next slice, read in the previous slice's `next` link
     * @param string  $order           newest (the default): the organizations most recently prospected first; lastExchangeAscending: the oldest last exchange first, those without one before; lastExchangeDescending: the latest last exchange first, those without one after; warmest: the warmest first, those without a conversation after; coldest: those without a conversation first, then the coldest
     * @param bool    $withoutNextStep only the organizations with neither an exchange to come nor an open to-do
     * @param string  $status          only the organizations with one of these prospecting statuses, separated by commas: neverContacted, contacted, inConversation, client. All of them when empty
     * @param string  $temperature     only the organizations with one of these temperatures, separated by commas: hot, warm, mild, cool, cold, none. All of them when empty
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'search-organizations', description: 'Search the organizations that the member\'s account prospects, by the start of their corporate name, their e-mail or their city, or of their contacts\' first or last names. Returns them in slices, the most recent first unless another order is asked for. Each one gives its last exchange, its next exchange, its open to-dos, the earliest due date among them, its number of contacts, its prospecting status (never contacted, contacted, in conversation or client, deduced from its exchanges and its won opportunities), its temperature (hot while an opportunity is open, then warm, mild, cool or cold from its last conversation (a call, a meeting or a video call done, or a message received), none without one), and the contacts the search found it by.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $q = '', ?string $after = null, string $order = 'newest', bool $withoutNextStep = false, string $status = '', string $temperature = ''): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new OrganizationListQuery($q, $after, $order, $withoutNextStep, $status, $temperature));

        return $this->results->of($this->organizations->search($this->access->member()->memberId(), $query));
    }
}
