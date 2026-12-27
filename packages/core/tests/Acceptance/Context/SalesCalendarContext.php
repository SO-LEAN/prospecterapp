<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\SalesCalendar\HolidayInCalendar;
use Prospecter\Core\Accounts\Application\SalesCalendar\LikelyBridge;
use Prospecter\Core\Accounts\Application\SalesCalendar\MySalesCalendar;
use Prospecter\Core\Accounts\Application\SalesCalendar\SchoolHolidaysInCalendar;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\Core\Acceptance\Expect;

/**
 * My account's sales calendar: the public holidays and the likely bridges of its region.
 */
final class SalesCalendarContext implements Context
{
    use SharesTheScenario;

    /** A postal code in each city the scenarios name. */
    private const array POSTAL_CODES = [
        'Strasbourg' => '67000',
        'Metz' => '57000',
        'Paris' => '75001',
        'Lyon' => '69001',
    ];

    private const array MONTHS = [
        'janvier' => 1, 'février' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6,
        'juillet' => 7, 'août' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'décembre' => 12,
    ];

    private const array WEEKDAYS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

    private const array HOLIDAYS = [
        'newYearsDay' => 'Jour de l\'an',
        'goodFriday' => 'Vendredi saint',
        'easterMonday' => 'Lundi de Pâques',
        'ascension' => 'Ascension',
        'whitMonday' => 'Lundi de Pentecôte',
        'labourDay' => 'Fête du Travail',
        'victoryInEurope' => 'Victoire 1945',
        'bastilleDay' => 'Fête nationale',
        'assumption' => 'Assomption',
        'allSaints' => 'Toussaint',
        'armistice' => 'Armistice 1918',
        'christmas' => 'Noël',
        'saintStephensDay' => 'Saint-Étienne',
    ];

    /** The school holidays by the words that follow "vacances". */
    public const array SCHOOL_BREAKS = [
        'de la Toussaint' => 'allSaints',
        'de Noël' => 'christmas',
        'd\'hiver' => 'winter',
        'de printemps' => 'spring',
        'du pont de l\'Ascension' => 'ascensionBridge',
        'd\'été' => 'summer',
    ];

    private const array NUMBERS = ['deux' => 2, 'onze' => 11, 'treize' => 13];
    private const array HOLIDAY_CALENDARS = ['d\'Alsace-Moselle' => 'alsaceMoselle', 'nationaux' => 'national'];

    private ?MySalesCalendar $calendar = null;
    private int $year = 0;
    private ?int $month = null;

    #[Given('l\'organisation :name qui utilise Prospecter, à :city')]
    public function anOrganizationUsingProspecterIn(string $name, string $city): void
    {
        $account = Account::open(new AccountId($this->application->newIdentity()), new LegalIdentity($name), $this->application->now());
        $this->scenario->openAccount($name, $account);
        $this->relocate($account, $city, $this->scenario->aMemberOf('le fondateur de '.$name, $name, ...Role::cases()));
    }

    #[Given('le compte est à :city')]
    public function theAccountIsIn(string $city): void
    {
        $me = $this->scenario->me();
        $this->relocate($this->application->accounts->get($me->accountId()), $city, $me);
    }

    #[When('/^je consulte mon calendrier de vente pour (?:(?<month>\S+) )?(?<year>\d{4})$/')]
    public function iViewMySalesCalendar(string $month, string $year): void
    {
        $this->year = (int) $year;
        $this->month = '' === $month ? null : self::MONTHS[$month];
        $this->calendar = $this->application->viewMySalesCalendar($this->year, $this->month);
    }

    #[Then('/^le (?<day>\S+ \d{1,2} \S+ \d{4}) est férié : (?<holiday>.+)$/')]
    public function theDayIsAPublicHoliday(string $day, string $holiday): void
    {
        $date = self::frenchDay($day);
        $found = array_find($this->calendar()->publicHolidaysIn($this->year, $this->month), static fn (HolidayInCalendar $publicHoliday): bool => $publicHoliday->day === $date);

        Expect::same($holiday, null === $found ? 'ouvré' : self::describe($found));
    }

    #[Then('/^il compte (?<count>\S+) jours fériés$/')]
    public function itCountsPublicHolidays(string $count): void
    {
        Expect::same(self::NUMBERS[$count], count($this->calendar()->publicHolidaysIn($this->year, $this->month)));
    }

    #[Then('/^il compte (?<count>\S+) jours fériés, sans le (?<first>.+) ni la (?<second>.+)$/')]
    public function itCountsPublicHolidaysWithout(string $count, string $first, string $second): void
    {
        $names = array_map(static fn (HolidayInCalendar $holiday): string => self::HOLIDAYS[$holiday->holiday], $this->calendar()->publicHolidaysIn($this->year, $this->month));

        Expect::same(self::NUMBERS[$count], count($names));
        Expect::same([], array_values(array_intersect([$first, $second], $names)));
    }

    #[Then('/^il suit les jours fériés (?<calendar>d\'Alsace-Moselle|nationaux)$/')]
    public function itFollowsTheHolidayCalendar(string $calendar): void
    {
        Expect::same(self::HOLIDAY_CALENDARS[$calendar], $this->calendar()->holidayCalendar());
    }

    #[Then('/^le (?<day>\S+ \d{1,2} \S+ \d{4}) est un pont probable après (?:l\'|le |la )(?<holiday>.+)$/')]
    public function theDayIsALikelyBridge(string $day, string $holiday): void
    {
        $date = self::frenchDay($day);
        $bridge = array_find($this->calendar()->likelyBridgesIn($this->year, $this->month), static fn (LikelyBridge $bridge): bool => $bridge->day === $date);

        Expect::same($holiday, null === $bridge ? 'pas un pont' : self::HOLIDAYS[$bridge->holiday]);
    }

    #[Then('/^du (?<first>\S+ \d{1,2} \S+) au (?<last>\S+ \d{1,2} \S+ (?<year>\d{4})) sont des vacances (?<holidays>.+), zone (?<zone>[ABC])$/')]
    public function theseDaysAreSchoolHolidays(string $first, string $last, string $year, string $holidays, string $zone): void
    {
        $found = array_values(array_filter($this->calendar()->schoolHolidaysDuring($this->year, $this->month), static fn (SchoolHolidaysInCalendar $each): bool => self::SCHOOL_BREAKS[$holidays] === $each->holidays && strtolower($zone) === $each->zone));

        Expect::same([[self::frenchDay($first.' '.$year), self::frenchDay($last)]], array_map(static fn (SchoolHolidaysInCalendar $each): array => [$each->from, $each->until], $found));
    }

    private function relocate(Account $account, string $city, Member $by): void
    {
        $account->relocateTo(new Address(postalCode: self::POSTAL_CODES[$city], city: $city, country: 'France'), null, by: $by, at: $this->application->now());
        $this->application->accounts->save($account);
    }

    private function calendar(): MySalesCalendar
    {
        return Expect::present($this->calendar, sprintf('My sales calendar was expected, got: %s', $this->application->refusal()?->getMessage()));
    }

    private static function describe(HolidayInCalendar $holiday): string
    {
        return self::HOLIDAYS[$holiday->holiday].($holiday->regional ? ' (Alsace-Moselle)' : '');
    }

    /**
     * "2026-04-03" for "vendredi 3 avril 2026". The weekday must be the date's.
     */
    private static function frenchDay(string $day): string
    {
        [$weekday, $date, $month, $year] = explode(' ', $day);
        $parsed = new \DateTimeImmutable(sprintf('%d-%02d-%02d', $year, self::MONTHS[$month], $date));
        Expect::same($weekday, self::WEEKDAYS[(int) $parsed->format('N') - 1]);

        return $parsed->format('Y-m-d');
    }
}
