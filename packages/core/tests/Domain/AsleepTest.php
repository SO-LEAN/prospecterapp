<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Sales\Domain\Rule\Asleep;

final class AsleepTest extends TestCase
{
    public function testAnOpportunityWithoutActivityForMoreThanTheDaysSleepsSinceItsLastActivity(): void
    {
        $this->assertSame(21, Asleep::forDays(new \DateTimeImmutable('2026-11-10 10:00'), new \DateTimeImmutable('2026-12-01 10:00'), Asleep::AFTER_DAYS));
    }

    public function testAnOpportunityWithoutActivityForJustTheDaysIsAwake(): void
    {
        $this->assertNull(Asleep::forDays(new \DateTimeImmutable('2026-11-17 10:00'), new \DateTimeImmutable('2026-12-01 10:00'), Asleep::AFTER_DAYS));
    }

    public function testTheDaysAreCountedFromDayToDay(): void
    {
        $this->assertSame(15, Asleep::forDays(new \DateTimeImmutable('2026-11-16 23:30'), new \DateTimeImmutable('2026-12-01 00:30'), Asleep::AFTER_DAYS));
    }

    public function testTheDaysAreThoseOfTheReadersCalendar(): void
    {
        $lateOnTheSixteenthInParis = new \DateTimeImmutable('2026-11-16 22:30', new \DateTimeZone('UTC'));

        $this->assertSame(15, Asleep::forDays($lateOnTheSixteenthInParis, new \DateTimeImmutable('2026-12-01 00:30', new \DateTimeZone('Europe/Paris')), Asleep::AFTER_DAYS));
    }

    public function testAnActivityStillToComeKeepsItAwake(): void
    {
        $this->assertNull(Asleep::forDays(new \DateTimeImmutable('2026-12-18 10:00'), new \DateTimeImmutable('2026-12-01 10:00'), Asleep::AFTER_DAYS));
    }
}
