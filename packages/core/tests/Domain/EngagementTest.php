<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Sales\Domain\Exception\InvalidDailyRate;
use Prospecter\Core\Sales\Domain\Exception\InvalidDuration;
use Prospecter\Core\Sales\Domain\Model\Engagement;

/** What an opportunity is worth: a daily rate in euro cents, times the days planned. */
final class EngagementTest extends TestCase
{
    public function testItsEstimatedAmountIsTheRateTimesTheDays(): void
    {
        $this->assertSame(3_900_000, Engagement::of(65_000, null, 60)->estimatedAmount());
    }

    public function testNothingIsEstimatedWithoutItsDays(): void
    {
        $this->assertNull(Engagement::of(65_000, null, null)->estimatedAmount());
    }

    public function testNothingIsEstimatedWithoutItsRate(): void
    {
        $this->assertNull(Engagement::of(null, null, 60)->estimatedAmount());
    }

    public function testARateOfOneCentIsKept(): void
    {
        $this->assertSame(1, Engagement::of(1, null, null)->dailyRate);
    }

    public function testARateOfNothingIsRefused(): void
    {
        $this->expectExceptionObject(InvalidDailyRate::because('A daily rate is at least one cent', 'dailyRate'));

        Engagement::of(0, null, null);
    }

    public function testADurationOfOneDayIsKept(): void
    {
        $this->assertSame(1, Engagement::of(null, null, 1)->days);
    }

    public function testADurationOfNoDayIsRefused(): void
    {
        $this->expectExceptionObject(InvalidDuration::because('A duration is at least one day', 'days'));

        Engagement::of(null, null, 0);
    }
}
