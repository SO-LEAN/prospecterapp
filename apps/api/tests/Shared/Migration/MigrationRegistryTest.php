<?php

declare(strict_types=1);

namespace Tests\App\Shared\Migration;

use App\Shared\Persistence\MigrationRegistry;
use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Marshaler;
use Symfony\Component\Clock\MockClock;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\MigrationOfTheTests;

class MigrationRegistryTest extends ApiTestCase
{
    public function testAMigrationRunIsKeptInItsContextTable(): void
    {
        $this->registry()->record(new MigrationOfTheTests('20261230093000', 'campaigns', 'Rename the predefined tags'));

        $this->assertSame(
            ['PK' => 'MIGRATION', 'SK' => '20261230093000', 'description' => 'Rename the predefined tags', 'ranAt' => '2026-12-30T09:30:00.000000Z'],
            self::storedItem(self::tableOf('campaigns'), 'MIGRATION', '20261230093000'),
        );
    }

    public function testAMigrationRecordedHasRun(): void
    {
        $registry = $this->registry();
        $registry->record(new MigrationOfTheTests('20261230093000', 'campaigns'));

        $this->assertTrue($registry->hasRun(new MigrationOfTheTests('20261230093000', 'campaigns')));
    }

    public function testAMigrationIsLookedForInItsOwnContextTable(): void
    {
        $registry = $this->registry();
        $registry->record(new MigrationOfTheTests('20261230093000', 'campaigns'));

        $this->assertFalse($registry->hasRun(new MigrationOfTheTests('20261230093000', 'reporting')));
    }

    public function testAMigrationOfAContextWithoutATableIsRefused(): void
    {
        $this->expectExceptionObject(new \LogicException('The context billing has no table to keep its migrations: config/tables.json does not declare it'));

        $this->registry()->record(new MigrationOfTheTests('20261230093000', 'billing'));
    }

    private function registry(): MigrationRegistry
    {
        return new MigrationRegistry(
            ['campaigns' => self::tableOf('campaigns')->name, 'reporting' => self::tableOf('reporting')->name],
            self::service(DynamoDbClient::class),
            self::service(Marshaler::class),
            new MockClock('2026-12-30 09:30:00 UTC'),
        );
    }
}
