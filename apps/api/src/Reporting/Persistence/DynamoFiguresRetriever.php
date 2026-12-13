<?php

declare(strict_types=1);

namespace App\Reporting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\ConsultFigures\OpportunityFigures;
use Prospecter\Core\Reporting\Application\Port\FiguresRetriever;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads an account's figures in a version from the items that `DynamoFactRepository` adds to (ADR 0088): its total,
 * its months, its regions, its loss reasons and its stages, in one query of its figures' partition. A figure never written reads as zero.
 */
final readonly class DynamoFiguresRetriever implements FiguresRetriever
{
    public function __construct(#[Target] private Table $reportingTable)
    {
    }

    public function of(int $version, AccountId $accountId, Month $month): FiguresResponse
    {
        $items = array_column($this->reportingTable->query(ReportingKeys::figures($version, $accountId->value)), null, 'SK');
        $total = Typed::document($items[ReportingKeys::TOTAL] ?? []);

        return new FiguresResponse(
            Typed::int($total['activeOrganizations'] ?? 0),
            Typed::int($total['locatedOrganizations'] ?? 0),
            Typed::int($total['contacts'] ?? 0),
            Typed::int($total[ReportingKeys::EXCHANGES] ?? 0),
            $month,
            self::figuresUnder(ReportingKeys::MONTH, ReportingKeys::EXCHANGES, $items),
            self::figuresUnder(ReportingKeys::REGION, ReportingKeys::ORGANIZATIONS, $items),
            new OpportunityFigures(
                Typed::int($total[ReportingKeys::WON_OPPORTUNITIES] ?? 0),
                Typed::int($total[ReportingKeys::LOST_OPPORTUNITIES] ?? 0),
                self::figuresUnder(ReportingKeys::LOSS, ReportingKeys::OPPORTUNITIES, $items),
                self::figuresUnder(ReportingKeys::STAGE, ReportingKeys::SECONDS, $items),
                self::figuresUnder(ReportingKeys::STAGE, ReportingKeys::PASSAGES, $items),
            ),
        );
    }

    /**
     * @param array<array-key, mixed> $items the figures' items by sort key
     *
     * @return array<string, int> the figure each item under the sort key prefix holds, by the rest of its sort key
     */
    private static function figuresUnder(string $prefix, string $figure, array $items): array
    {
        $figures = [];

        foreach ($items as $sortKey => $item) {
            if (str_starts_with((string) $sortKey, $prefix)) {
                $figures[substr((string) $sortKey, strlen($prefix))] = Typed::int(Typed::document($item)[$figure] ?? 0);
            }
        }

        return $figures;
    }
}
