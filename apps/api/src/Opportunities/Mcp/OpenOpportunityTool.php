<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\Input\OpportunityInput;
use App\Opportunities\OpportunityComposition;
use App\Security\ToolAccess;
use App\Shared\CommandBus;
use App\Shared\Identities;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Symfony\Component\Clock\ClockInterface;

/**
 * `POST /api/opportunities`, for an AI (ADR 0163).
 */
#[Adapts('api_opportunities_open')]
final readonly class OpenOpportunityTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private Identities $identities,
        private CommandBus $commandBus,
        private ClockInterface $clock,
        private OpportunityComposition $opportunities,
        private ToolResults $results,
    ) {
    }

    /**
     * @param string  $name           its name
     * @param ?string $organizationId the organization it deals with; without it, the exchange's organization
     * @param ?string $exchangeId     the exchange it is opened from, which is linked to it
     * @param ?string $endClientId    the end client's organization id, when an IT services company brings the deal
     * @param ?string $interlocutorId the contact it deals with, a contact of the organization; without it, the exchange's contact
     * @param ?int    $dailyRate      the daily rate, in euro cents
     * @param ?string $startsOn       the day it would start, Y-m-d
     * @param ?int    $days           how many days it would last
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'open-opportunity', description: 'Open an opportunity with an organization, or from an exchange with one. It starts at the discovery stage of the pipeline. Returns the opportunity.', annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: false, idempotentHint: false, openWorldHint: false))]
    public function __invoke(string $name, ?string $organizationId = null, ?string $exchangeId = null, ?string $endClientId = null, ?string $interlocutorId = null, ?int $dailyRate = null, ?string $startsOn = null, ?int $days = null): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $input = $this->inputs->valid(new OpportunityInput($name, $organizationId, $exchangeId, $endClientId, $interlocutorId, $dailyRate, $startsOn, $days));
        $memberId = $this->access->member()->memberId();
        $id = $this->identities->next();
        $this->commandBus->dispatch($input->openingOf($memberId, $id, $this->clock->now()));

        return $this->results->of($this->opportunities->read($memberId, $id));
    }
}
