<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\Input\OpportunityHistoryQuery;
use App\Opportunities\OpportunityComposition;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/opportunities/closed`, for an AI (ADR 0163).
 */
#[Adapts('api_opportunities_closed')]
final readonly class ShowOpportunityHistoryTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private OpportunityComposition $opportunities,
        private ToolResults $results,
    ) {
    }

    /**
     * @param ?string $outcome  `won` or `lost`; both by default
     * @param ?string $from     the period's first day, `Y-m-d`, from its start on the member's clock
     * @param ?string $to       the period's last day, `Y-m-d`, to its end on the member's clock
     * @param ?string $timeZone the member's time zone, such as Europe/Paris, on which the period's days are read; UTC by default
     * @param ?string $after    the next link gives it: the history goes on after this opportunity
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'list-closed-opportunities', description: 'List the account\'s closed opportunities, the last closed first, twenty at a time: only the won or the lost ones, closed in a period. Each gives its organization, interlocutor, daily rate, outcome, loss reason, closing moment and timeline. Returns the history.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(?string $outcome = null, ?string $from = null, ?string $to = null, ?string $timeZone = null, ?string $after = null): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new OpportunityHistoryQuery($outcome, $from, $to, $timeZone, $after));

        return $this->results->of($this->opportunities->history($this->access->member()->memberId(), $query));
    }
}
