<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\Port\SchoolCalendarUnavailable;
use Prospecter\Core\Accounts\Application\SalesCalendar\ConsultMySalesCalendar\SchoolHolidaysInCalendar;
use Prospecter\Core\Accounts\Application\SalesCalendar\RenewSchoolHolidays\RenewSchoolHolidays;
use Prospecter\Core\Accounts\Application\SalesCalendar\SynchronizeSchoolHolidays\SynchronizeSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Tests\Core\Acceptance\Expect;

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

    private ?SchoolCalendarUnavailable $failure = null;

    #[Given('/^les vacances (?<holidays>.+) (?<year>\d{4}) de la zone (?<zone>[ABC]) déjà synchronisées$/')]
    public function theseHolidaysAlreadySynchronized(string $holidays, string $year, string $zone): void
    {
        $this->application->synchronizedSchoolHolidays->replaceWith([...$this->application->synchronizedSchoolHolidays->all(), self::published($holidays, $year, $zone)], $this->application->now());
    }

    #[Given('/^l\'Éducation nationale publie les vacances (?<holidays>.+) (?<year>\d{4}) de la zone (?<zone>[ABC])$/')]
    public function theNationalEducationPublishes(string $holidays, string $year, string $zone): void
    {
        $this->application->schoolCalendar->publish(self::published($holidays, $year, $zone));
    }

    #[Given('l\'Éducation nationale ne répond pas')]
    public function theNationalEducationDoesNotAnswer(): void
    {
        $this->application->schoolCalendar->stopAnswering();
    }

    #[When('le super administrateur synchronise les vacances scolaires')]
    public function theSuperAdministratorSynchronizesTheSchoolHolidays(): void
    {
        try {
            $this->application->dispatch(new SynchronizeSchoolHolidays($this->application->now()));
        } catch (SchoolCalendarUnavailable $unavailable) {
            $this->failure = $unavailable;
        }
    }

    #[When('le planning renouvelle les vacances scolaires')]
    public function theScheduleRenewsTheSchoolHolidays(): void
    {
        $this->application->dispatch(new RenewSchoolHolidays($this->application->now()));
    }

    #[Then('la synchronisation échoue : l\'Éducation nationale ne répond pas')]
    public function theSynchronizationFails(): void
    {
        Expect::same('The National Education does not answer', $this->failure?->getMessage());
    }

    #[Then('/^mon calendrier de vente montre (?:toujours )?les vacances (?<holidays>.+) (?<year>\d{4}), zone (?<zone>[ABC])$/')]
    public function mySalesCalendarShows(string $holidays, string $year, string $zone): void
    {
        Expect::same([self::shown(self::published($holidays, $year, $zone))], $this->schoolHolidaysShownIn((int) $year));
    }

    /**
     * @return list<list<string>>
     */
    private function schoolHolidaysShownIn(int $year): array
    {
        $calendar = Expect::present($this->application->consultMySalesCalendar($year, null), 'My sales calendar was expected');

        return array_map(static fn (SchoolHolidaysInCalendar $each): array => [$each->holidays, $each->zone, $each->from, $each->until], $calendar->schoolHolidays);
    }

    /**
     * @return list<string>
     */
    private static function shown(SchoolHoliday $holiday): array
    {
        return [$holiday->break->value, $holiday->zone->value, $holiday->from, $holiday->until];
    }

    #[Then('/^mon calendrier de vente ne montre pas encore les vacances (?<holidays>.+) (?<year>\d{4}), zone (?<zone>[ABC])$/')]
    public function mySalesCalendarDoesNotShowYet(string $holidays, string $year, string $zone): void
    {
        Expect::same(false, in_array(self::shown(self::published($holidays, $year, $zone)), $this->schoolHolidaysShownIn((int) $year), true));
    }

    private static function published(string $holidays, string $year, string $zone): SchoolHoliday
    {
        $break = SchoolBreak::from(SalesCalendarContext::SCHOOL_BREAKS[$holidays]);
        $zone = SchoolZone::from(strtolower($zone));
        [$from, $until] = self::PUBLISHED[sprintf('%s %s %s', $break->value, $year, $zone->value)];

        return new SchoolHoliday($break, $zone, $from, $until);
    }
}
