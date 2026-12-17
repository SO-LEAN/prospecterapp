<?php

declare(strict_types=1);

namespace App\Me\Mcp;

use App\Me\Input\SalesCalendarQuery;
use App\Me\MySalesCalendarReader;
use App\Security\ToolAccess;
use App\Shared\Mcp\Adapts;
use App\Shared\Mcp\ToolInputs;
use App\Shared\Mcp\ToolResults;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;

/**
 * `GET /api/me/sales-calendar`, for an AI (ADR 0163).
 */
#[Adapts('api_me_sales_calendar')]
final readonly class ConsultMySalesCalendarTool
{
    public function __construct(
        private ToolAccess $access,
        private ToolInputs $inputs,
        private MySalesCalendarReader $mySalesCalendarReader,
        private ToolResults $results,
    ) {
    }

    /**
     * @param int  $year  the year, from 2000 to 2100
     * @param ?int $month the month, from 1 to 12. Without it, the whole year
     *
     * @return array<string, mixed>
     */
    #[McpTool(name: 'get-my-sales-calendar', description: 'Get the public holidays and the likely bridges of the member\'s account\'s region over a year or a month, and every zone\'s school holidays that overlap it, to avoid planning sales on those days.', annotations: new ToolAnnotations(readOnlyHint: true))]
    public function __invoke(int $year, ?int $month = null): array
    {
        $this->access->denyUnlessGranted('ROLE_USER');
        $period = $this->inputs->mapped(SalesCalendarQuery::class, ['year' => $year, 'month' => $month]);

        return $this->results->of($this->mySalesCalendarReader->read($this->access->member()->memberId(), $period->year(), $period->month));
    }
}
