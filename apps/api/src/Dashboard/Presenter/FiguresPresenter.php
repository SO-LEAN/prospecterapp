<?php

declare(strict_types=1);

namespace App\Dashboard\Presenter;

use App\Dashboard\Resource\DashboardStatsResource;
use App\Dashboard\Resource\LossReasonFigureResource;
use App\Dashboard\Resource\MonthFigureResource;
use App\Dashboard\Resource\OpportunityFiguresResource;
use App\Dashboard\Resource\RegionFigureResource;
use App\Dashboard\Resource\StageFigureResource;
use Prospecter\Core\Reporting\Application\ConsultFigures\ConsultFiguresOutput;
use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\ConsultFigures\LossReasonFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\MonthFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\OpportunityFigures;
use Prospecter\Core\Reporting\Application\ConsultFigures\RegionFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\StageFigure;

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
            opportunities: self::opportunities($figures->opportunities),
        );
    }

    private static function opportunities(OpportunityFigures $opportunities): OpportunityFiguresResource
    {
        return new OpportunityFiguresResource(
            won: $opportunities->won,
            lost: $opportunities->lost,
            conversionRate: $opportunities->conversionRate,
            stages: array_map(static fn (StageFigure $stage): StageFigureResource => new StageFigureResource($stage->stage, $stage->passages, $stage->averageDays), $opportunities->stages),
            lossReasons: array_map(static fn (LossReasonFigure $reason): LossReasonFigureResource => new LossReasonFigureResource($reason->reason, $reason->opportunities), $opportunities->lossReasons),
        );
    }
}
