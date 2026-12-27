<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Application\Port\SynchronizedSchoolHolidays;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Model\SchoolBreak;
use Prospecter\Core\Accounts\Domain\Model\SchoolHoliday;
use Prospecter\Core\Accounts\Domain\Model\SchoolZone;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\OutsideServices;

/**
 * The super administrator synchronizes the school holidays with the National Education now, for every account. The
 * National Education is answered by a double.
 */
#[Group('api')]
class SchoolHolidaysApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testTheSuperAdministratorSynchronizesTheSchoolHolidays(): void
    {
        self::service(OutsideServices::class)->schoolCalendarPublishes(
            ['description' => 'Vacances d\'Hiver', 'population' => '-', 'zones' => 'Zone B', 'start_date' => '2028-02-04T23:00:00+00:00', 'end_date' => '2028-02-20T23:00:00+00:00'],
        );
        $this->login($this->aSuperAdministrator('super-administrator'));

        $this->requestJson('POST', '/api/school-holidays/synchronize');

        $this->assertResponseStatusCodeSame(204);
        $this->assertEquals([new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2028-02-05', '2028-02-21')], self::service(SynchronizedSchoolHolidays::class)->all());
    }

    public function testAnUnreachableNationalEducationKeepsTheLastHolidays(): void
    {
        $winter = new SchoolHoliday(SchoolBreak::Winter, SchoolZone::B, '2027-02-20', '2027-03-08');
        self::service(SynchronizedSchoolHolidays::class)->replaceWith([$winter], new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->login($this->aSuperAdministrator('super-administrator'));

        $problem = $this->requestJson('POST', '/api/school-holidays/synchronize');

        $this->assertResponseStatusCodeSame(503);
        $this->assertSame([503, 'schoolCalendarUnreachable'], [$problem['status'], $problem['reason']]);
        $this->assertEquals([$winter], self::service(SynchronizedSchoolHolidays::class)->all());
    }

    public function testMyAccountOffersTheSuperAdministratorToSynchronizeTheSchoolHolidays(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $links = Typed::document($this->requestJson('GET', '/api/me')['_links']);

        $this->assertSame(['href' => '/api/school-holidays/synchronize', 'method' => 'POST'], $links['synchronizeSchoolHolidays'] ?? null);
    }

    public function testMyAccountOffersNoAdministratorOfAnAccountToSynchronizeTheSchoolHolidays(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));

        $links = Typed::document($this->requestJson('GET', '/api/me')['_links']);

        $this->assertArrayNotHasKey('synchronizeSchoolHolidays', $links);
    }
}
