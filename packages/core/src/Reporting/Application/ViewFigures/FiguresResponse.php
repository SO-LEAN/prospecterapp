<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\SharedKernel\Domain\Location\InseeGeography;

final readonly class FiguresResponse
{
    private const int LEADING_REGIONS = 3;
    private const int MONTHS_SHOWN = 6;

    public int $exchangesThisMonth;

    /** @var list<MonthFigure> */
    public array $exchangesByMonth;

    public int $unlocatedOrganizations;

    /** @var list<RegionFigure> */
    public array $leadingRegions;

    public int $otherLocatedOrganizations;

    /**
     * @param array<string, int>     $exchangesByMonth
     * @param array<int|string, int> $locatedByRegion
     */
    public function __construct(
        public int $activeOrganizations,
        public int $locatedOrganizations,
        public int $contacts,
        public int $exchanges,
        Month $month,
        array $exchangesByMonth = [],
        array $locatedByRegion = [],
        public OpportunityFigures $opportunities = new OpportunityFigures(),
    ) {
        $this->exchangesThisMonth = $exchangesByMonth[$month->value] ?? 0;
        $this->exchangesByMonth = self::monthsEndingWith($month, $exchangesByMonth);
        $this->unlocatedOrganizations = $activeOrganizations - $locatedOrganizations;
        $this->leadingRegions = array_slice(self::regionsByLocatedOrganizations($locatedByRegion), 0, self::LEADING_REGIONS);
        $this->otherLocatedOrganizations = $locatedOrganizations - array_sum(array_map(static fn (RegionFigure $region): int => $region->organizations, $this->leadingRegions));
    }

    /**
     * @param array<string, int> $exchangesByMonth
     *
     * @return list<MonthFigure>
     */
    private static function monthsEndingWith(Month $month, array $exchangesByMonth): array
    {
        $months = [];

        for ($shown = 0; $shown < self::MONTHS_SHOWN; ++$shown) {
            array_unshift($months, new MonthFigure($month->value, $exchangesByMonth[$month->value] ?? 0));
            $month = $month->previous();
        }

        return $months;
    }

    /**
     * @param array<int|string, int> $locatedByRegion
     *
     * @return list<RegionFigure>
     */
    private static function regionsByLocatedOrganizations(array $locatedByRegion): array
    {
        $names = InseeGeography::regions();
        $regions = [];

        foreach (array_filter($locatedByRegion) as $code => $organizations) {
            $regions[] = new RegionFigure((string) $code, $names[$code], $organizations);
        }

        usort($regions, static fn (RegionFigure $one, RegionFigure $another): int => [$another->organizations, $one->name] <=> [$one->organizations, $another->name]);

        return $regions;
    }

    public static function zero(Month $month): self
    {
        return new self(0, 0, 0, 0, $month);
    }
}
