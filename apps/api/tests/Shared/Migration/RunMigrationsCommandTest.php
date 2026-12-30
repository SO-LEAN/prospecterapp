<?php

declare(strict_types=1);

namespace Tests\App\Shared\Migration;

use App\Shared\Command\RunMigrationsCommand;
use App\Shared\Migration\Migration;
use App\Shared\Migration\Migrations;
use App\Shared\Persistence\MigrationRegistry;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\MigrationOfTheTests;

class RunMigrationsCommandTest extends ApiTestCase
{
    public function testWithoutAMigrationPendingTheConsoleSaysSo(): void
    {
        self::recordThePendingMigrations();
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:migrations:run'));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('No migration was pending.', $tester->getDisplay());
    }

    public function testTheConsoleRunsThePendingMigrationsAndSaysWhichInTheirOrder(): void
    {
        $later = new MigrationOfTheTests('20270105080000', 'reporting', 'Count the regions again');
        $earlier = new MigrationOfTheTests('20261230093000', 'campaigns', 'Rename the predefined tags');
        $tester = self::consoleOf($later, $earlier);

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSame([1, 1], [$earlier->runs, $later->runs]);
        $this->assertMatchesRegularExpression('/20261230093000 campaigns: Rename the predefined tags.*\n.*20270105080000 reporting: Count the regions again/', $tester->getDisplay());
    }

    public function testAFailingMigrationStopsTheConsoleWhichFailsAndNamesIt(): void
    {
        $failing = new MigrationOfTheTests('20261230093000', 'campaigns', 'Rename the predefined tags', fails: true);
        $next = new MigrationOfTheTests('20270105080000', 'reporting', 'Count the regions again');
        $tester = self::consoleOf($failing, $next);

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertSame(0, $next->runs);
        $this->assertStringContainsString('20261230093000 campaigns failed: The migration 20261230093000 failed', $tester->getDisplay());
    }

    /** The demonstration is written in the current shape, as if each migration had run on it. */
    private static function recordThePendingMigrations(): void
    {
        foreach (self::service(Migrations::class)->pending() as $migration) {
            self::service(MigrationRegistry::class)->record($migration);
        }
    }

    private static function consoleOf(Migration ...$migrations): CommandTester
    {
        return new CommandTester(new Command(null, new RunMigrationsCommand(new Migrations($migrations, self::service(MigrationRegistry::class)))));
    }
}
