<?php

declare(strict_types=1);

namespace App\Dashboard\Presenter;

use App\Dashboard\Resource\DashboardStatsResource;
use App\Dashboard\Resource\MonthFigureResource;
use App\Dashboard\Resource\RegionFigureResource;
use Prospecter\Core\Reporting\Application\ConsultFigures\ConsultFiguresOutput;
use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\ConsultFigures\MonthFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\RegionFigure;

/**
 * Presents my organization's figures for its dashboard. It is built for one call and keeps the resource (ADR 0085).
 */
final class FiguresPresenter implements ConsultFiguresOutput
{
    public private(set) DashboardStatsResource $resource;

    public function present(FiguresResponse $figures): void
    {
        $this->resource = new DashboardStatsResource(
            activeOrganizations: $figures->activeOrganizations,
            locatedOrganizations: $figures->locatedOrganizations,
            unlocatedOrganizations: $figures->unlocatedOrganizations,
            leadingRegions: array_map(static fn (RegionFigure $region): RegionFigureResource => new RegionFigureResource($region->code, $region->name, $region->organizations), $figures->leadingRegions),
            otherLocatedOrganizations: $figures->otherLocatedOrganizations,
            contacts: $figures->contacts,
            exchanges: $figures->exchanges,
            exchangesThisMonth: $figures->exchangesThisMonth,
            exchangesByMonth: array_map(static fn (MonthFigure $month): MonthFigureResource => new MonthFigureResource($month->month, $month->exchanges), $figures->exchangesByMonth),
        );
    }
}
