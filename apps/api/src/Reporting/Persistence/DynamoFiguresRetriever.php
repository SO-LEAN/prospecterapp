<?php

declare(strict_types=1);

namespace App\Reporting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\Port\FiguresRetriever;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads an account's figures in a version from the items that `DynamoFactRepository` adds to (ADR 0088): its total,
 * its month and its regions, in one query of its figures' partition. A figure never written reads as zero.
 */
final readonly class DynamoFiguresRetriever implements FiguresRetriever
{
    public function __construct(private Table $reportingTable)
    {
    }

    public function of(int $version, AccountId $accountId, Month $month): FiguresResponse
    {
        $items = array_column($this->reportingTable->query(ReportingKeys::figures($version, $accountId->value)), null, 'SK');
        $total = Typed::document($items[ReportingKeys::TOTAL] ?? []);
        $ofTheMonth = Typed::document($items[ReportingKeys::month($month)] ?? []);

        return new FiguresResponse(
            Typed::int($total['activeOrganizations'] ?? 0),
            Typed::int($total['locatedOrganizations'] ?? 0),
            Typed::int($total['contacts'] ?? 0),
            Typed::int($total[ReportingKeys::EXCHANGES] ?? 0),
            Typed::int($ofTheMonth[ReportingKeys::EXCHANGES] ?? 0),
            self::locatedByRegion($items),
        );
    }

    /**
     * @param array<array-key, mixed> $items the figures' items by sort key
     *
     * @return array<string, int> each region's located organizations, by its INSEE code
     */
    private static function locatedByRegion(array $items): array
    {
        $regions = [];

        foreach ($items as $sortKey => $item) {
            if (str_starts_with((string) $sortKey, ReportingKeys::REGION)) {
                $regions[substr((string) $sortKey, strlen(ReportingKeys::REGION))] = Typed::int(Typed::document($item)[ReportingKeys::ORGANIZATIONS] ?? 0);
            }
        }

        return $regions;
    }
}
