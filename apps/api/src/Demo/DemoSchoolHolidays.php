<?php

declare(strict_types=1);

namespace App\Demo;

use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;

/**
 * The school holidays of the demonstration, as data.education.gouv.fr published them on 1 December 2026. Each runs
 * from its first day until the day school starts again, that day excluded. The demonstration needs no network.
 */
final class DemoSchoolHolidays
{
    /** The holidays that every zone shares. */
    private const array EVERY_ZONE = [
        ['allSaints', '2025-10-18', '2025-11-03'],
        ['christmas', '2025-12-20', '2026-01-05'],
        ['ascensionBridge', '2026-05-14', '2026-05-18'],
        ['summer', '2026-07-04', '2026-09-01'],
        ['allSaints', '2026-10-17', '2026-11-02'],
        ['christmas', '2026-12-19', '2027-01-04'],
        ['ascensionBridge', '2027-05-06', '2027-05-10'],
        ['summer', '2027-07-03', '2027-09-02'],
        ['allSaints', '2027-10-23', '2027-11-08'],
        ['christmas', '2027-12-18', '2028-01-03'],
        ['ascensionBridge', '2028-05-25', '2028-05-29'],
    ];

    /** Each zone's own winter and spring holidays. */
    private const array EACH_ZONE = [
        'a' => [
            ['winter', '2026-02-07', '2026-02-23'],
            ['spring', '2026-04-04', '2026-04-20'],
            ['winter', '2027-02-13', '2027-03-01'],
            ['spring', '2027-04-10', '2027-04-26'],
            ['winter', '2028-02-19', '2028-03-06'],
            ['spring', '2028-04-22', '2028-05-09'],
        ],
        'b' => [
            ['winter', '2026-02-14', '2026-03-02'],
            ['spring', '2026-04-11', '2026-04-27'],
            ['winter', '2027-02-20', '2027-03-08'],
            ['spring', '2027-04-17', '2027-05-03'],
            ['winter', '2028-02-05', '2028-02-21'],
            ['spring', '2028-04-08', '2028-04-24'],
        ],
        'c' => [
            ['winter', '2026-02-21', '2026-03-09'],
            ['spring', '2026-04-18', '2026-05-04'],
            ['winter', '2027-02-06', '2027-02-22'],
            ['spring', '2027-04-03', '2027-04-19'],
            ['winter', '2028-02-12', '2028-02-28'],
            ['spring', '2028-04-15', '2028-05-02'],
        ],
    ];

    /**
     * @return list<SchoolHoliday>
     */
    public static function all(): array
    {
        $holidays = [];

        foreach (self::EACH_ZONE as $zone => $own) {
            foreach ([...self::EVERY_ZONE, ...$own] as [$break, $from, $until]) {
                $holidays[] = new SchoolHoliday(SchoolBreak::from($break), SchoolZone::from($zone), $from, $until);
            }
        }

        return $holidays;
    }
}
