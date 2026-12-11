<?php

declare(strict_types=1);

namespace App\Opportunities\Mcp;

use App\Opportunities\Input\PipelineQuery;
use App\Opportunities\PipelineComposition;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/pipeline`, for an AI (ADR 0163).
 */
#[Adapts('api_pipeline')]
final readonly class ShowPipelineTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private PipelineComposition $pipeline,
        private ToolResults $results,
    ) {
    }

    /**
     * @param ?string $timeZone the member's time zone, such as Europe/Paris, on which the days in a stage are counted; UTC by default
     * @param ?string $after    a stage's next link gives it: that stage continues after this opportunity
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get-pipeline', description: 'Get the account\'s open opportunities by stage: each stage\'s count and estimated amount, and its last entered opportunities, twenty at a time. Returns the pipeline.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(?string $timeZone = null, ?string $after = null): array
    {
        $this->access->denyUnlessGranted('ROLE_PROSPECTOR');
        $query = $this->inputs->valid(new PipelineQuery($timeZone, $after));

        return $this->results->of($this->pipeline->read($this->access->member()->memberId(), $query->timeZone, $query->after));
    }
}
