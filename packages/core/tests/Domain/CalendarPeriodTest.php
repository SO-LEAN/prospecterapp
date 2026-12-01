<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Exception\CalendarPeriodReversed;
use Prospecter\Core\Prospecting\Domain\Exception\CalendarPeriodTooLong;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;

final class CalendarPeriodTest extends TestCase
{
    #[DataProvider('readAtOnce')]
    public function testSixWeeksAtMost(string $from, string $until): void
    {
        $period = new CalendarPeriod(new \DateTimeImmutable($from), new \DateTimeImmutable($until));

        $this->assertEquals(new \DateTimeImmutable($until), $period->until);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function readAtOnce(): iterable
    {
        yield 'a day' => ['2026-11-17T00:00:00+01:00', '2026-11-18T00:00:00+01:00'];
        yield 'six weeks' => ['2026-10-26T00:00:00+01:00', '2026-12-07T00:00:00+01:00'];
        yield 'six weeks gaining an hour at the change of time' => ['2026-09-28T00:00:00+02:00', '2026-11-09T00:00:00+01:00'];
    }

    #[DataProvider('tooLong')]
    public function testNeverLonger(string $from, string $until): void
    {
        $this->expectException(CalendarPeriodTooLong::class);

        new CalendarPeriod(new \DateTimeImmutable($from), new \DateTimeImmutable($until));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function tooLong(): iterable
    {
        yield 'six weeks and a minute' => ['2026-10-26T00:00:00+01:00', '2026-12-07T00:01:00+01:00'];
        yield 'six weeks and a day losing an hour at the change of time' => ['2027-03-01T00:00:00+01:00', '2027-04-13T00:00:00+02:00'];
    }

    #[DataProvider('reversed')]
    public function testItEndsAfterItStarts(string $until): void
    {
        $this->expectException(CalendarPeriodReversed::class);

        new CalendarPeriod(new \DateTimeImmutable('2026-11-17T00:00:00+01:00'), new \DateTimeImmutable($until));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function reversed(): iterable
    {
        yield 'when it starts' => ['2026-11-17T00:00:00+01:00'];
        yield 'before' => ['2026-11-16T00:00:00+01:00'];
    }

    #[DataProvider('days')]
    public function testItsDaysOnTheClockOfItsReader(string $from, string $until, string $first, string $last): void
    {
        $period = new CalendarPeriod(new \DateTimeImmutable($from), new \DateTimeImmutable($until));

        $this->assertSame([$first, $last], [$period->firstDay(), $period->lastDay()]);
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function days(): iterable
    {
        yield 'a day' => ['2026-11-17T00:00:00+01:00', '2026-11-18T00:00:00+01:00', '2026-11-17', '2026-11-17'];
        yield 'a week read in New York' => ['2026-11-09T00:00:00-05:00', '2026-11-16T00:00:00-05:00', '2026-11-09', '2026-11-15'];
        yield 'over a change of time' => ['2026-10-19T00:00:00+02:00', '2026-11-02T00:00:00+01:00', '2026-10-19', '2026-11-01'];
    }

    #[DataProvider('wholeMonths')]
    public function testTheMonthItHoldsWhole(string $from, string $until, ?string $month): void
    {
        $period = new CalendarPeriod(new \DateTimeImmutable($from), new \DateTimeImmutable($until));

        $this->assertSame($month, $period->wholeMonth());
    }

    /**
     * @return iterable<string, array{string, string, ?string}>
     */
    public static function wholeMonths(): iterable
    {
        yield 'a month\'s grid' => ['2026-10-26T00:00:00+01:00', '2026-12-07T00:00:00+01:00', '2026-11'];
        yield 'the month itself' => ['2026-11-01T00:00:00+01:00', '2026-12-01T00:00:00+01:00', '2026-11'];
        yield 'a month but its last day' => ['2026-11-01T00:00:00+01:00', '2026-11-30T00:00:00+01:00', null];
        yield 'a week' => ['2026-11-16T00:00:00+01:00', '2026-11-23T00:00:00+01:00', null];
        yield 'a month read in New York' => ['2026-11-01T00:00:00-04:00', '2026-12-01T00:00:00-05:00', '2026-11'];
        yield 'a month over a change of time' => ['2026-03-30T00:00:00+02:00', '2026-05-11T00:00:00+02:00', '2026-04'];
    }
}
