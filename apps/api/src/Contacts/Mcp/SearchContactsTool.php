<?php

declare(strict_types=1);

namespace App\Contacts\Mcp;

use App\Contacts\ContactSearchComposition;
use App\PersonalData\Input\ContactListQuery;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/contacts`, for an AI (ADR 0163).
 */
#[Adapts('api_contacts_search')]
final readonly class SearchContactsTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private ContactSearchComposition $contacts,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string  $q           the start of the searched contacts' name, or their email with the right to manage personal data. An empty value finds them all
     * @param ?string $after       the next slice's cursor, read in the previous slice's link `next`
     * @param string  $order       newest (the default): the contacts most recently collected first; warmest: the warmest first, those without a conversation last; coldest: those without a conversation first, then the coldest. On a tie, the newest first
     * @param string  $temperature only the contacts with one of these temperatures, separated by commas: hot, warm, mild, cool, cold, none. All of them when empty
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'search-contacts', description: 'Search the account\'s contacts by the start of their name, with their organizations, their last exchange held, their prospecting status (never contacted, contacted or in conversation, deduced from all the exchanges with them), their temperature (hot while an open opportunity names them, then warm, mild, cool or cold from the last conversation with them (a call, a meeting or a video call done, or a message received), none without one) and their tags, by slices, the most recent first unless an order by temperature is asked for. With the right to manage personal data, it also searches by e-mail.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $q = '', ?string $after = null, string $order = 'newest', string $temperature = ''): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new ContactListQuery(q: $q, after: $after, order: $order, temperature: $temperature));

        return $this->results->of($this->contacts->search($this->access->member()->memberId(), $query));
    }
}
