<?php

declare(strict_types=1);

namespace App\Accounts\SchoolCalendar;

use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Port\SchoolCalendar;
use Prospecter\Core\Accounts\Application\Port\SchoolCalendarUnavailable;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads the school holidays of mainland France's zones from the National Education's open data
 * (data.education.gouv.fr, dataset `fr-en-calendrier-scolaire`). The service is free and needs no key.
 *
 * @see https://data.education.gouv.fr/explore/dataset/fr-en-calendrier-scolaire/
 */
final readonly class DataEducationSchoolCalendar implements SchoolCalendar
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire(env: 'APP_SCHOOL_CALENDAR_URL')]
        private string $exportUrl,
    ) {
    }

    /** The days of mainland France: the dataset gives each day's midnight there, in UTC. */
    private const string MAINLAND_FRANCE = 'Europe/Paris';

    /** One record per zone and holidays: the dataset repeats them for each académie. */
    private const string FIELDS = 'description,population,zones,start_date,end_date';

    /** The holidays by the dataset's description. */
    private const array BREAKS = [
        'Vacances de la Toussaint' => SchoolBreak::AllSaints,
        'Vacances de Noël' => SchoolBreak::Christmas,
        'Vacances d\'Hiver' => SchoolBreak::Winter,
        'Vacances de Printemps' => SchoolBreak::Spring,
        'Pont de l\'Ascension' => SchoolBreak::AscensionBridge,
        'Vacances d\'Été' => SchoolBreak::Summer,
    ];

    /** The zones by the dataset's name. */
    private const array ZONES = [
        'Zone A' => SchoolZone::A,
        'Zone B' => SchoolZone::B,
        'Zone C' => SchoolZone::C,
    ];

    public function holidays(): array
    {
        try {
            return self::holidaysIn($this->exported());
        } catch (ExceptionInterface|\UnexpectedValueException $failure) {
            throw SchoolCalendarUnavailable::because('The National Education\'s school calendar did not answer', $failure);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function exported(): array
    {
        return Typed::documents($this->httpClient->request('GET', $this->exportUrl, [
            'query' => [
                'select' => self::FIELDS,
                'group_by' => self::FIELDS,
                'where' => 'zones in ("Zone A","Zone B","Zone C") and population != "Enseignants"',
            ],
        ])->toArray());
    }

    /**
     * @param list<array<string, mixed>> $records
     *
     * @return list<SchoolHoliday>
     */
    private static function holidaysIn(array $records): array
    {
        return array_values(array_map(self::holidayOf(...), array_filter($records, self::isHolidays(...))));
    }

    /**
     * Whether a record gives holidays, rather than a moment such as the start of the summer holidays.
     *
     * @param array<string, mixed> $record
     */
    private static function isHolidays(array $record): bool
    {
        return isset(self::BREAKS[Typed::string($record['description'])]);
    }

    /**
     * @param array<string, mixed> $record
     */
    private static function holidayOf(array $record): SchoolHoliday
    {
        return new SchoolHoliday(self::BREAKS[Typed::string($record['description'])], self::ZONES[Typed::string($record['zones'])], self::dayOf($record['start_date']), self::dayOf($record['end_date']));
    }

    private static function dayOf(mixed $moment): string
    {
        return new \DateTimeImmutable(Typed::string($moment))->setTimezone(new \DateTimeZone(self::MAINLAND_FRANCE))->format('Y-m-d');
    }
}
