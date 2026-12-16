<?php

declare(strict_types=1);

namespace Tests\App\Accounts\SchoolCalendar;

use App\Shared\ScheduledTasksFunction;
use Bref\Context\Context;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\OutsideServices;

/**
 * The daily schedule of an instance takes the school holidays again once the last ones are six months old, and
 * `app:school-holidays:synchronize` takes them at once. The clock of the tests says it is 2026-10-15 09:00 UTC, and
 * the National Education is answered by a double.
 */
class SynchronizeSchoolHolidaysTest extends ApiTestCase
{
    private const array WINTER_2028 = ['description' => 'Vacances d\'Hiver', 'population' => '-', 'zones' => 'Zone B', 'start_date' => '2028-02-04T23:00:00+00:00', 'end_date' => '2028-02-20T23:00:00+00:00'];

    public function testTheDailyFunctionOfTheScheduleRenewsHolidaysSixMonthsOld(): void
    {
        self::service(SynchronizedSchoolHolidays::class)->replaceWith([], new \DateTimeImmutable('2026-04-15 09:00 UTC'));
        self::service(OutsideServices::class)->schoolCalendarPublishes(self::WINTER_2028);

        $answer = self::service(ScheduledTasksFunction::class)->handle([], new Context('request', 0, 'function', 'trace'));

        $this->assertSame(['renewed' => 1], $answer['ran']['renew-school-holidays']);
        $this->assertEquals([new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2028-02-05', '2028-02-21')], self::service(SynchronizedSchoolHolidays::class)->all());
    }

    public function testTheDailyFunctionOfTheScheduleKeepsHolidaysLessThanSixMonthsOld(): void
    {
        $winter = new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2027-02-20', '2027-03-08');
        self::service(SynchronizedSchoolHolidays::class)->replaceWith([$winter], new \DateTimeImmutable('2026-04-15 09:01 UTC'));
        self::service(OutsideServices::class)->schoolCalendarPublishes(self::WINTER_2028);

        $answer = self::service(ScheduledTasksFunction::class)->handle([], new Context('request', 0, 'function', 'trace'));

        $this->assertSame(['renewed' => 0], $answer['ran']['renew-school-holidays']);
        $this->assertEquals([$winter], self::service(SynchronizedSchoolHolidays::class)->all());
    }

    public function testTheConsoleSynchronizesTheSchoolHolidaysAtOnce(): void
    {
        self::service(OutsideServices::class)->schoolCalendarPublishes(self::WINTER_2028);
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:school-holidays:synchronize'));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('1 school holiday(s) synchronized', $tester->getDisplay());
        $this->assertEquals([new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2028-02-05', '2028-02-21')], self::service(SynchronizedSchoolHolidays::class)->all());
    }
}
