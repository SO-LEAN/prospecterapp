<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;

/**
 * The school holidays that the National Education publishes, and their synchronization.
 */
final class SchoolHolidaysContext implements Context
{
    use SharesTheScenario;

    /** The dates the National Education gives each zone's holidays: their first day, and the day school starts again. */
    private const array PUBLISHED = [
        'winter 2027 b' => ['2027-02-20', '2027-03-08'],
        'winter 2028 b' => ['2028-02-05', '2028-02-21'],
    ];

    #[Given('/^les vacances (?<holidays>.+) (?<year>\d{4}) de la zone (?<zone>[ABC]) déjà synchronisées$/')]
    public function theseHolidaysAlreadySynchronized(string $holidays, string $year, string $zone): void
    {
        $this->application->synchronizedSchoolHolidays->replaceWith([...$this->application->synchronizedSchoolHolidays->all(), self::published($holidays, $year, $zone)], $this->application->now());
    }

    private static function published(string $holidays, string $year, string $zone): SchoolHoliday
    {
        $break = SchoolBreak::from(SalesCalendarContext::SCHOOL_BREAKS[$holidays]);
        $zone = SchoolZone::from(strtolower($zone));
        [$from, $until] = self::PUBLISHED[sprintf('%s %s %s', $break->value, $year, $zone->value)];

        return new SchoolHoliday($break, $zone, $from, $until);
    }
}
