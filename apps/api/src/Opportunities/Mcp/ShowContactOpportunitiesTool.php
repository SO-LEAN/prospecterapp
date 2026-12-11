<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\OpportunityComposition;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/contacts/{id}/opportunities`, for an AI (ADR 0163).
 */
#[Adapts('api_contacts_opportunities')]
final readonly class ShowContactOpportunitiesTool
{
    public function __construct(
        private ToolAccess $access,
        private OpportunityComposition $opportunities,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string $id the contact's id
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'list-contact-opportunities', description: 'Get the opportunities that name a contact as their interlocutor, closed ones included. Returns the opportunities.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(string $id): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');

        return $this->results->of($this->opportunities->ofContact($this->access->member()->memberId(), $id));
    }
}
