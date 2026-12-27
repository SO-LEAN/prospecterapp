<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Sales\Domain\Model\LossReason;
use Prospecter\Core\Sales\Domain\Model\Outcome;

/** How an opportunity ended: won, or lost for a reason with a comment. */
final class OutcomeTest extends TestCase
{
    private const string MOMENT = '2026-12-18 11:00';

    public function testALossKeepsItsCommentTrimmed(): void
    {
        $this->assertSame('100 € de trop', Outcome::lost(LossReason::Price, '  100 € de trop ', new \DateTimeImmutable(self::MOMENT))->comment);
    }

    public function testABlankCommentIsNoComment(): void
    {
        $this->assertNull(Outcome::lost(LossReason::Price, '  ', new \DateTimeImmutable(self::MOMENT))->comment);
    }

    public function testAWinHasNoLossReason(): void
    {
        $outcome = Outcome::won(new \DateTimeImmutable(self::MOMENT));

        $this->assertEquals([true, null, null], [$outcome->isWon(), $outcome->lossReason, $outcome->comment]);
    }
}
