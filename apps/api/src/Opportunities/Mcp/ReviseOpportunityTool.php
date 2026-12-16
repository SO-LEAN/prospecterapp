<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\Input\OpportunityRevisionInput;
use App\Shared\Mcp\Adapts;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\ReviseOpportunity\ReviseOpportunity;

/** `PATCH /api/opportunities/{id}`, for an AI (ADR 0163). */
#[Adapts('api_opportunities_revise')]
final readonly class ReviseOpportunityTool
{
    public function __construct(private OpportunityWrites $writes)
    {
    }

    /**
     * @param string  $id             the opportunity's id
     * @param string  $name           its name
     * @param ?string $endClientId    the end client's organization id, when an IT services company brings the deal
     * @param ?string $interlocutorId the contact it deals with, a contact of its organization
     * @param ?int    $dailyRate      the daily rate, in euro cents
     * @param ?string $startsOn       the day it would start, Y-m-d
     * @param ?int    $days           how many days it would last
     * @param ?string $notes          what the member writes to keep its context: the client, what was said, why it was
     *                                won or lost
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'update-opportunity', description: 'Correct an opportunity\'s name, end client, interlocutor, engagement and notes. What is left out is taken off. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: true, openWorldHint: false))]
    public function __invoke(string $id, string $name, ?string $endClientId = null, ?string $interlocutorId = null, ?int $dailyRate = null, ?string $startsOn = null, ?int $days = null, ?string $notes = null): array
    {
        return $this->writes->write(
            $id,
            new OpportunityRevisionInput($name, $endClientId, $interlocutorId, $dailyRate, $startsOn, $days, $notes),
            static fn (OpportunityRevisionInput $input, OpportunitySheet $opportunity, string $memberId, \DateTimeImmutable $now): ReviseOpportunity => $input->revisionOf($memberId, $opportunity->id, $now),
        );
    }
}
