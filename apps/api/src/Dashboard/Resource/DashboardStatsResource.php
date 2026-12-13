<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

/**
 * My organization's figures: the organizations it prospects, those placed on the map and those still to place, the
 * located ones by region (the three regions holding the most, then the others together), its contacts, the exchanges
 * it keeps, the exchanges in the current month, those of the last six months, the oldest first, and what its
 * opportunities teach.
 */
final readonly class DashboardStatsResource
{
    /**
     * @param list<RegionFigureResource> $leadingRegions   the three regions holding the most located organizations, the most first
     * @param list<MonthFigureResource>  $exchangesByMonth the last six months, ending with the current one, the oldest first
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
