<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

/**
 * My organization's figures: the organizations it prospects, those placed on the map and those still to place, the
 * located ones by region (the three regions holding the most, then the others together), its contacts, the exchanges
 * it keeps, and the exchanges in the current month.
 */
final readonly class DashboardStatsResource
{
    /**
     * @param list<RegionFigureResource> $leadingRegions the three regions holding the most located organizations, the most first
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
    ) {
    }
}
