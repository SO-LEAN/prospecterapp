<?php

declare(strict_types=1);

namespace Tests\App\Shared\Migration;

use App\Shared\Migration\Migration;
use App\Shared\Migration\Migrations;
use App\Shared\Persistence\MigrationRegistry;
use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Marshaler;
use Symfony\Component\Clock\MockClock;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\MigrationOfTheTests;

class MigrationsTest extends ApiTestCase
{
    public function testThePendingMigrationsComeInTheOrderOfTheirVersions(): void
    {
        $migrations = self::migrations(new MigrationOfTheTests('20270105080000'), new MigrationOfTheTests('20261230093000', 'reporting'));

        $this->assertSame(['20261230093000', '20270105080000'], self::versionsOf($migrations->pending()));
    }

    public function testRunningAMigrationMigratesOnce(): void
    {
        $migration = new MigrationOfTheTests('20261230093000');

        self::migrations($migration)->run($migration);

        $this->assertSame(1, $migration->runs);
    }

    public function testAMigrationRunIsNoLongerPending(): void
    {
        $run = new MigrationOfTheTests('20261230093000');
        $migrations = self::migrations($run, new MigrationOfTheTests('20270105080000'));

        $migrations->run($run);

        $this->assertSame(['20270105080000'], self::versionsOf($migrations->pending()));
    }

    public function testAFailingMigrationStaysPending(): void
    {
        $failing = new MigrationOfTheTests('20261230093000', fails: true);
        $migrations = self::migrations($failing);

        try {
            $migrations->run($failing);
            $this->fail('The migration should have failed');
        } catch (\RuntimeException $failure) {
            $this->assertSame('The migration 20261230093000 failed', $failure->getMessage());
        }

        $this->assertSame(['20261230093000'], self::versionsOf($migrations->pending()));
    }

    public function testTwoMigrationsOfOneVersionAreRefused(): void
    {
        $migrations = self::migrations(new MigrationOfTheTests('20261230093000'), new MigrationOfTheTests('20261230093000', 'reporting'));

        $this->expectExceptionObject(new \LogicException('Two migrations have the version 20261230093000: a version orders them, so each needs its own'));

        $migrations->pending();
    }

    private static function migrations(Migration ...$migrations): Migrations
    {
        return new Migrations($migrations, self::registry());
    }

    private static function registry(): MigrationRegistry
    {
        return new MigrationRegistry(
            ['campaigns' => self::tableOf('campaigns')->name, 'reporting' => self::tableOf('reporting')->name],
            self::service(DynamoDbClient::class),
            self::service(Marshaler::class),
            new MockClock('2026-12-30 09:30:00 UTC'),
        );
    }

    /**
     * @param list<Migration> $migrations
     *
     * @return list<string>
     */
    private static function versionsOf(array $migrations): array
    {
        return array_map(static fn (Migration $migration): string => $migration->version(), $migrations);
    }
}
