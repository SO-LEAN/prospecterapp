<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

final readonly class DashboardStatsResource
{
    /**
     * @param list<RegionFigureResource> $leadingRegions
     * @param list<MonthFigureResource>  $exchangesByMonth
     */
    public function __construct(
        public int $activeOrganizations,
        public int $locatedOrganizations,
        public int $unlocatedOrganizations,
        public array $leadingRegions,
        public int $otherLocatedOrganizations,
        public int $contacts,
        public int $exchanges,
        public int $exchangesThisMonth,
        public array $exchangesByMonth,
        public OpportunityFiguresResource $opportunities,
    ) {
    }
}
