<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Reporting\Domain\Model\FiguresChange;
use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\Reporting\Domain\Model\OpportunityId;
use Prospecter\Core\Reporting\Domain\Model\StagePassage;
use Prospecter\Core\Reporting\Domain\Rule\FiguresDelta;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * What an opportunity adds to its account's figures: how it ended, and the time it spent in each stage it left.
 */
class OpportunityFactTest extends TestCase
{
    private const string ACCOUNT = '0199a000-0000-7000-8000-000000000001';
    private const string OPPORTUNITY = '0199a000-0000-7000-8000-000000000004';
    private const int DAY = 86400;

    public function testAWonOpportunityCountsAsWon(): void
    {
        $this->assertEquals(new FiguresChange(wonOpportunities: 1), self::opportunity(outcome: 'won')->contribution());
    }

    public function testALostOpportunityCountsAsLostForItsReason(): void
    {
        $this->assertEquals(new FiguresChange(lostOpportunities: 1, lossReasons: ['price' => 1]), self::opportunity(outcome: 'lost', lossReason: 'price')->contribution());
    }

    public function testAnErasedOpportunityCountsNoMore(): void
    {
        $erased = new OpportunityFact(new AccountId(self::ACCOUNT), new OpportunityId(self::OPPORTUNITY), 0, false, [], 'won');

        $this->assertEquals(FiguresChange::none(), $erased->contribution());
    }

    public function testAStageLeftCountsTheTimeSpentInIt(): void
    {
        $passages = StagePassage::through(['discovery', 'qualification'], [self::moment('2026-12-01 10:00'), self::moment('2026-12-05 10:00')], null);

        $this->assertEquals(new FiguresChange(secondsByStage: ['discovery' => 4 * self::DAY], passagesByStage: ['discovery' => 1]), self::opportunity(passages: $passages)->contribution());
    }

    public function testClosingLeavesTheStageItHadReached(): void
    {
        $passages = StagePassage::through(['discovery', 'proposal', 'discovery'], [self::moment('2026-12-01 10:00'), self::moment('2026-12-02 10:00'), self::moment('2026-12-05 10:00')], self::moment('2026-12-08 10:00'));

        $this->assertEquals(
            new FiguresChange(wonOpportunities: 1, secondsByStage: ['discovery' => 4 * self::DAY, 'proposal' => 3 * self::DAY], passagesByStage: ['discovery' => 2, 'proposal' => 1]),
            self::opportunity(outcome: 'won', passages: $passages)->contribution(),
        );
    }

    public function testAnOpportunityErasedOnceLostLeavesItsFigures(): void
    {
        $lost = self::opportunity(outcome: 'lost', lossReason: 'timing', passages: [new StagePassage('negotiation', self::DAY)]);
        $erased = new OpportunityFact(new AccountId(self::ACCOUNT), new OpportunityId(self::OPPORTUNITY), 0, false);

        $this->assertEquals(
            new FiguresChange(lostOpportunities: -1, lossReasons: ['timing' => -1], secondsByStage: ['negotiation' => -self::DAY], passagesByStage: ['negotiation' => -1]),
            FiguresDelta::between($lost, $erased),
        );
    }

    public function testAnOpportunityErasedOnceWonLeavesTheWonOnes(): void
    {
        $erased = new OpportunityFact(new AccountId(self::ACCOUNT), new OpportunityId(self::OPPORTUNITY), 0, false);

        $this->assertEquals(new FiguresChange(wonOpportunities: -1), FiguresDelta::between(self::opportunity(outcome: 'won'), $erased));
    }

    public function testAnOpportunityWonAfterItsFirstStageAddsTheWonAndTheStageItLeft(): void
    {
        $open = self::opportunity();
        $won = self::opportunity(outcome: 'won', passages: [new StagePassage('discovery', 2 * self::DAY)]);

        $this->assertEquals(new FiguresChange(wonOpportunities: 1, secondsByStage: ['discovery' => 2 * self::DAY], passagesByStage: ['discovery' => 1]), FiguresDelta::between($open, $won));
    }

    private static function moment(string $moment): \DateTimeImmutable
    {
        return new \DateTimeImmutable($moment, new \DateTimeZone('UTC'));
    }

    /**
     * @param list<StagePassage> $passages
     */
    private static function opportunity(?string $outcome = null, ?string $lossReason = null, array $passages = []): OpportunityFact
    {
        return new OpportunityFact(new AccountId(self::ACCOUNT), new OpportunityId(self::OPPORTUNITY), 1, true, $passages, $outcome, $lossReason);
    }
}
