<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\Input\SleepingOpportunitiesQuery;
use App\Opportunities\SleepingOpportunitiesComposition;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/me/sleeping-opportunities`, for an AI (ADR 0163).
 */
#[Adapts('api_me_sleeping_opportunities')]
final readonly class ShowSleepingOpportunitiesTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private SleepingOpportunitiesComposition $sleepingOpportunities,
        private ToolResults $results,
    ) {
    }

    /**
     * @param ?string $timeZone        the member's time zone, such as Europe/Paris, on which the days are counted; UTC by default
     * @param ?string $at              the moment of the reading, with its offset (2026-11-15T09:00:00+01:00); now by default
     * @param ?int    $asleepAfterDays the days without activity after which an open opportunity sleeps; 14 by default
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'list-sleeping-opportunities', description: 'List the account\'s open opportunities that sleep: nothing happened to them for more than the given days, and no exchange linked to them is to come. The longest asleep comes first.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(?string $timeZone = null, ?string $at = null, ?int $asleepAfterDays = null): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->mapped(SleepingOpportunitiesQuery::class, ['timeZone' => $timeZone, 'at' => $at, 'asleepAfterDays' => $asleepAfterDays]);

        return $this->results->of($this->sleepingOpportunities->read($this->access->member(), $query));
    }
}
