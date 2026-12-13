<?php

declare(strict_types=1);

namespace Tests\Core\Application\Reporting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Reporting\Application\ConsultFigures\LossReasonFigure;
use Prospecter\Core\Reporting\Application\ConsultFigures\OpportunityFigures;
use Prospecter\Core\Reporting\Application\ConsultFigures\StageFigure;

/**
 * What an account's opportunities teach, worked out from the figures Reporting keeps: the rate and the averages
 * rounded as a member reads them, the loss reasons the most frequent first.
 */
class OpportunityFiguresTest extends TestCase
{
    private const int A_DAY = 86400;

    public function testTheConversionRateIsRoundedUpToTheNearestPercent(): void
    {
        $this->assertSame(67, new OpportunityFigures(won: 2, lost: 1)->conversionRate);
    }

    public function testTheConversionRateIsRoundedDownToTheNearestPercent(): void
    {
        $this->assertSame(33, new OpportunityFigures(won: 1, lost: 2)->conversionRate);
    }

    public function testAStagesAverageIsRoundedToATenthOfADay(): void
    {
        $figures = new OpportunityFigures(secondsByStage: ['discovery' => 5 * self::A_DAY], passagesByStage: ['discovery' => 3]);

        $this->assertEquals(new StageFigure('discovery', 3, 1.7), $figures->stages[0]);
    }

    public function testTheMostFrequentLossReasonComesFirst(): void
    {
        $figures = new OpportunityFigures(lossReasons: ['price' => 1, 'timing' => 3]);

        $this->assertEquals([new LossReasonFigure('timing', 3), new LossReasonFigure('price', 1)], $figures->lossReasons);
    }

    public function testLossReasonsAsFrequentComeByTheirCode(): void
    {
        $figures = new OpportunityFigures(lossReasons: ['timing' => 1, 'price' => 1]);

        $this->assertEquals([new LossReasonFigure('price', 1), new LossReasonFigure('timing', 1)], $figures->lossReasons);
    }
}
